<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Emotional Intelligence and Academic Performance Prediction engine.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_eiassesspro;

defined('MOODLE_INTERNAL') || die();

/**
 * Emotional Intelligence and Academic Performance Prediction engine.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class predictor {
    /**
     * Save student EI assessment responses and generate updated course performance predictions.
     *
     * @param int $userid
     * @param int $courseid
     * @param \stdClass $formdata
     * @return array
     */
    public static function save_assessment_and_predict(int $userid, int $courseid, \stdClass $formdata): array {
        global $DB;

        $sa1 = (int)($formdata->sa1 ?? 3);
        $sa2 = (int)($formdata->sa2 ?? 3);
        $sr1 = (int)($formdata->sr1 ?? 3);
        $sr2 = (int)($formdata->sr2 ?? 3);
        $mo1 = (int)($formdata->mo1 ?? 3);
        $mo2 = (int)($formdata->mo2 ?? 3);
        $em1 = (int)($formdata->em1 ?? 3);
        $em2 = (int)($formdata->em2 ?? 3);
        $ss1 = (int)($formdata->ss1 ?? 3);
        $ss2 = (int)($formdata->ss2 ?? 3);

        $sa = ($sa1 + $sa2) / 2.0;
        $sr = ($sr1 + $sr2) / 2.0;
        $mo = ($mo1 + $mo2) / 2.0;
        $em = ($em1 + $em2) / 2.0;
        $ss = ($ss1 + $ss2) / 2.0;

        $weighted = ($sr * 0.30) + ($mo * 0.30) + ($sa * 0.15) + ($ss * 0.15) + ($em * 0.10);
        $overallei = round((($weighted - 1.0) / 4.0) * 100.0, 2);

        $record = (object)[
            'userid' => $userid,
            'courseid' => $courseid,
            'selfawareness' => round($sa, 2),
            'selfregulation' => round($sr, 2),
            'motivation' => round($mo, 2),
            'empathy' => round($em, 2),
            'socialskills' => round($ss, 2),
            'overall_ei' => $overallei,
            'timecreated' => time(),
        ];

        $DB->insert_record('local_eiassesspro_ei', $record);

        return self::predict_academic_performance($userid, $courseid);
    }

    /**
     * Calculate academic performance tier combining latest EI score with Moodle LMS engagement.
     *
     * @param int $userid
     * @param int $courseid
     * @return array
     */
    public static function predict_academic_performance(int $userid, int $courseid): array {
        global $DB;

        $assessments = $DB->get_records(
            'local_eiassesspro_ei',
            ['userid' => $userid, 'courseid' => $courseid],
            'timecreated DESC',
            '*',
            0,
            1
        );

        $eiscore = 50.0;
        $insights = [];

        if (!empty($assessments)) {
            $latest = reset($assessments);
            $eiscore = (float)$latest->overall_ei;

            if ((float)$latest->selfregulation < 3.0) {
                $insights[] = get_string('insight_low_sr', 'local_eiassesspro');
            }
            if ((float)$latest->motivation < 3.0) {
                $insights[] = get_string('insight_low_mo', 'local_eiassesspro');
            }
            if ((float)$latest->socialskills < 3.0) {
                $insights[] = get_string('insight_low_ss', 'local_eiassesspro');
            }
            if ((float)$latest->selfregulation >= 4.0 && (float)$latest->motivation >= 4.0) {
                $insights[] = get_string('insight_strong_sr_mo', 'local_eiassesspro');
            }
        } else {
            $insights[] = get_string('insight_no_ei', 'local_eiassesspro');
        }

        // 1. Assignment submission progress (50 pts).
        $totalassign = $DB->count_records('assign', ['course' => $courseid]);
        $submitsql = "SELECT COUNT(s.id)
                        FROM {assign_submission} s
                        JOIN {assign} a ON a.id = s.assignment
                       WHERE a.course = :courseid
                         AND s.userid = :userid
                         AND s.status = 'submitted'
                         AND s.latest = 1";
        $submitted = $DB->count_records_sql($submitsql, ['courseid' => $courseid, 'userid' => $userid]);
        $assignpts = ($totalassign > 0) ? min(50.0, ($submitted / $totalassign) * 50.0) : 35.0;

        // 2. Course gradebook standing (35 pts) - exclude hidden grades/items unless visible.
        $gradepts = 22.0;
        $coursecontext = \context_course::instance($courseid);
        $canviewhidden = has_capability('moodle/grade:viewhidden', $coursecontext, $userid);

        $gradesql = "SELECT gg.id, gg.finalgrade, gg.hidden AS gradehidden, gg.locktime,
                            gi.id AS itemid, gi.grademax, gi.hidden AS itemhidden, gi.locktime AS itemlocktime
                       FROM {grade_grades} gg
                       JOIN {grade_items} gi ON gi.id = gg.itemid
                      WHERE gi.courseid = :courseid
                        AND gi.itemtype = 'course'
                        AND gg.userid = :userid";
        $coursegrade = $DB->get_record_sql($gradesql, ['courseid' => $courseid, 'userid' => $userid]);

        if ($coursegrade && $coursegrade->finalgrade !== null && (float)$coursegrade->grademax > 0) {
            $now = time();
            $itemhidden = ((int)$coursegrade->itemhidden === 1) ||
                ((int)$coursegrade->itemhidden > 1 && (int)$coursegrade->itemhidden > $now);
            $gradehidden = ((int)$coursegrade->gradehidden === 1) ||
                ((int)$coursegrade->gradehidden > 1 && (int)$coursegrade->gradehidden > $now);

            if ($canviewhidden || (!$itemhidden && !$gradehidden)) {
                $gradepts = ((float)$coursegrade->finalgrade / (float)$coursegrade->grademax) * 35.0;
            }
        }

        // 3. Forum participation (15 pts).
        $forumsql = "SELECT COUNT(fp.id)
                       FROM {forum_posts} fp
                       JOIN {forum_discussions} fd ON fd.id = fp.discussion
                      WHERE fd.course = :courseid
                        AND fp.userid = :userid";
        $posts = $DB->count_records_sql($forumsql, ['courseid' => $courseid, 'userid' => $userid]);
        $forumpts = min(15.0, $posts * 3.0);

        $lmsscore = round($assignpts + $gradepts + $forumpts, 2);
        $predictedpct = round(($eiscore * 0.45) + ($lmsscore * 0.55), 2);

        if ($predictedpct >= 80.0) {
            $level = get_string('tier_high', 'local_eiassesspro');
        } else if ($predictedpct >= 65.0) {
            $level = get_string('tier_proficient', 'local_eiassesspro');
        } else if ($predictedpct >= 50.0) {
            $level = get_string('tier_developing', 'local_eiassesspro');
        } else {
            $level = get_string('tier_atrisk', 'local_eiassesspro');
        }

        $existing = $DB->get_record('local_eiassesspro_pr', [
            'userid' => $userid,
            'courseid' => $courseid,
        ]);

        $preddata = (object)[
            'userid' => $userid,
            'courseid' => $courseid,
            'ei_score' => $eiscore,
            'lms_engagement_score' => $lmsscore,
            'predicted_grade_pct' => $predictedpct,
            'performance_level' => $level,
            'insights' => json_encode($insights),
            'timemodified' => time(),
        ];

        if ($existing) {
            $preddata->id = $existing->id;
            $DB->update_record('local_eiassesspro_pr', $preddata);
        } else {
            $DB->insert_record('local_eiassesspro_pr', $preddata);
        }

        return [
            'ei_score' => $eiscore,
            'lms_score' => $lmsscore,
            'predicted_pct' => $predictedpct,
            'performance_level' => $level,
            'insights' => $insights,
        ];
    }

    /**
     * Compute cross-course average scores and an overall academic remark for a student
     * across an explicit list of authorized course IDs.
     *
     * @param int $userid
     * @param array $allowedcourseids
     * @param int $limitcourses
     * @return array
     */
    public static function get_overall_student_summary(int $userid, array $allowedcourseids = [], int $limitcourses = 10): array {
        global $DB;

        $courseids = array_values(array_unique(array_filter(array_map('intval', $allowedcourseids), static function($id) {
            return $id > 1;
        })));

        if (empty($courseids) || $limitcourses <= 0) {
            return [
                'coursecount' => 0,
                'avg_ei' => 0.0,
                'avg_lms' => 0.0,
                'avg_predicted_pct' => 0.0,
                'remark' => get_string('nopredictionsyet', 'local_eiassesspro'),
                'courses' => [],
            ];
        }

        [$insql, $inparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $inparams['userid'] = $userid;

        $sql = "SELECT p.id, p.courseid, c.fullname, p.ei_score, p.lms_engagement_score,
                       p.predicted_grade_pct, p.performance_level, p.timemodified
                  FROM {local_eiassesspro_pr} p
                  JOIN {course} c ON c.id = p.courseid
                 WHERE p.userid = :userid
                   AND p.courseid $insql
                   AND c.id > 1
                   AND c.visible = 1
              ORDER BY p.timemodified DESC, p.id DESC";

        $rows = $DB->get_recordset_sql($sql, $inparams);
        $courses = [];
        foreach ($rows as $row) {
            $cid = (int)$row->courseid;
            if (!isset($courses[$cid])) {
                $courses[$cid] = $row;
                if (count($courses) >= $limitcourses) {
                    break;
                }
            }
        }
        $rows->close();

        if (empty($courses)) {
            return [
                'coursecount' => 0,
                'avg_ei' => 0.0,
                'avg_lms' => 0.0,
                'avg_predicted_pct' => 0.0,
                'remark' => get_string('nopredictionsyet', 'local_eiassesspro'),
                'courses' => [],
            ];
        }

        $count = count($courses);
        $sumei = 0.0;
        $sumlms = 0.0;
        $sumpred = 0.0;

        foreach ($courses as $rec) {
            $sumei += (float)$rec->ei_score;
            $sumlms += (float)$rec->lms_engagement_score;
            $sumpred += (float)$rec->predicted_grade_pct;
        }

        $avgei = round($sumei / $count, 2);
        $avglms = round($sumlms / $count, 2);
        $avgpred = round($sumpred / $count, 2);

        if ($avgpred >= 80.0 && $avgei >= 70.0) {
            $remark = get_string('remark_strong', 'local_eiassesspro');
        } else if ($avgpred >= 65.0) {
            $remark = get_string('remark_satisfactory', 'local_eiassesspro');
        } else if ($avgpred >= 50.0) {
            $remark = get_string('remark_moderate', 'local_eiassesspro');
        } else {
            $remark = get_string('remark_priority', 'local_eiassesspro');
        }

        return [
            'coursecount' => $count,
            'avg_ei' => $avgei,
            'avg_lms' => $avglms,
            'avg_predicted_pct' => $avgpred,
            'remark' => $remark,
            'courses' => $courses,
        ];
    }
}
