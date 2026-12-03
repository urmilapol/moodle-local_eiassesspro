<?php
namespace local_eiperformancepro;

defined('MOODLE_INTERNAL') || die();

class predictor {

    /**
     * Save a student's EI assessment and immediately run the academic performance prediction.
     */
    public static function save_assessment_and_predict(int $userid, int $courseid, \stdClass $formdata): array {
        global $DB;

        $sa = ($formdata->sa1 + $formdata->sa2) / 2.0;
        $sr = ($formdata->sr1 + $formdata->sr2) / 2.0;
        $mo = ($formdata->mo1 + $formdata->mo2) / 2.0;
        $em = ($formdata->em1 + $formdata->em2) / 2.0;
        $ss = ($formdata->ss1 + $formdata->ss2) / 2.0;

        // Weighted EI composite score normalized to 0-100.
        // Self-regulation (30%) and Motivation (30%) carry the highest academic predictive weight.
        $weighted_1_to_5 = ($sr * 0.30) + ($mo * 0.30) + ($sa * 0.15) + ($ss * 0.15) + ($em * 0.10);
        $overall_ei = round((($weighted_1_to_5 - 1.0) / 4.0) * 100.0, 2);

        $record = (object)[
            'userid' => $userid,
            'courseid' => $courseid,
            'selfawareness' => round($sa, 2),
            'selfregulation' => round($sr, 2),
            'motivation' => round($mo, 2),
            'empathy' => round($em, 2),
            'socialskills' => round($ss, 2),
            'overall_ei' => $overall_ei,
            'timecreated' => time(),
        ];

        $DB->insert_record('local_ei_assessments', $record);

        return self::predict_academic_performance($userid, $courseid);
    }

    /**
     * Predict academic performance tier using EI domain scores + live Moodle LMS behavior.
     */
    public static function predict_academic_performance(int $userid, int $courseid): array {
        global $DB;

        // 1. Fetch latest EI assessment (default to neutral 50.0 if not yet taken).
        $assessments = $DB->get_records(
            'local_ei_assessments',
            ['userid' => $userid, 'courseid' => $courseid],
            'timecreated DESC',
            '*',
            0,
            1
        );

        $ei_score = 50.0;
        $insights = [];
        $latest_ei = null;

        if (!empty($assessments)) {
            $latest_ei = reset($assessments);
            $ei_score = (float)$latest_ei->overall_ei;

            // Domain-specific diagnostic feedback.
            if ((float)$latest_ei->selfregulation < 3.0) {
                $insights[] = 'Low Self-Regulation: High vulnerability to exam anxiety and procrastination; recommend breaking assignments into smaller milestones.';
            }
            if ((float)$latest_ei->motivation < 3.0) {
                $insights[] = 'Low Intrinsic Motivation: May disengage after difficult topics; recommend mentor check-in and goal-setting.';
            }
            if ((float)$latest_ei->socialskills < 3.0) {
                $insights[] = 'Low Social/Help-Seeking Score: Unlikely to ask questions when stuck; encourage study-group pairing.';
            }
            if ((float)$latest_ei->selfregulation >= 4.0 && (float)$latest_ei->motivation >= 4.0) {
                $insights[] = 'Strong Self-Regulation & Motivation: High resilience and strong predictor of top-tier course completion.';
            }
        } else {
            $insights[] = 'EI self-assessment not yet completed; prediction relies primarily on LMS activity.';
        }

        // 2. Compute LMS Engagement & Behavioral Score (0-100).
        // A. On-time Assignment Submission Rate (50 points max).
        $totalassign = $DB->count_records('assign', ['course' => $courseid]);
        $submitsql = "SELECT COUNT(s.id)
                        FROM {assign_submission} s
                        JOIN {assign} a ON a.id = s.assignment
                       WHERE a.course = :courseid
                         AND s.userid = :userid
                         AND s.status = 'submitted'";
        $submitted = $DB->count_records_sql($submitsql, ['courseid' => $courseid, 'userid' => $userid]);
        $assign_pts = ($totalassign > 0) ? min(50.0, ($submitted / $totalassign) * 50.0) : 35.0;

        // B. Current Course Gradebook Standing (35 points max).
        $gradesql = "SELECT gg.finalgrade, gi.grademax
                       FROM {grade_grades} gg
                       JOIN {grade_items} gi ON gi.id = gg.itemid
                      WHERE gi.courseid = :courseid
                        AND gi.itemtype = 'course'
                        AND gg.userid = :userid";
        $coursegrade = $DB->get_record_sql($gradesql, ['courseid' => $courseid, 'userid' => $userid]);
        $grade_pts = 22.0; // Default baseline before grades are posted.
        if ($coursegrade && $coursegrade->finalgrade !== null && (float)$coursegrade->grademax > 0) {
            $grade_pts = ((float)$coursegrade->finalgrade / (float)$coursegrade->grademax) * 35.0;
        }

        // C. Forum & Peer Collaboration Activity (15 points max).
        $forumsql = "SELECT COUNT(fp.id)
                       FROM {forum_posts} fp
                       JOIN {forum_discussions} fd ON fd.id = fp.discussion
                      WHERE fd.course = :courseid
                        AND fp.userid = :userid";
        $posts = $DB->count_records_sql($forumsql, ['courseid' => $courseid, 'userid' => $userid]);
        $forum_pts = min(15.0, $posts * 3.0);

        $lms_score = round($assign_pts + $grade_pts + $forum_pts, 2);

        // 3. Combined Academic Performance Prediction (45% EI + 55% LMS Behavior).
        $predicted_pct = round(($ei_score * 0.45) + ($lms_score * 0.55), 2);

        if ($predicted_pct >= 80.0) {
            $level = 'High Distinction (A)';
        } else if ($predicted_pct >= 65.0) {
            $level = 'Proficient / On-Track (B)';
        } else if ($predicted_pct >= 50.0) {
            $level = 'Developing / Moderate (C)';
        } else {
            $level = 'At-Risk / Needs Support (D/F)';
        }

        // Save or update prediction record.
        $existing = $DB->get_record('local_ei_predictions', [
            'userid' => $userid,
            'courseid' => $courseid,
        ]);

        $preddata = (object)[
            'userid' => $userid,
            'courseid' => $courseid,
            'ei_score' => $ei_score,
            'lms_engagement_score' => $lms_score,
            'predicted_grade_pct' => $predicted_pct,
            'performance_level' => $level,
            'insights' => json_encode($insights),
            'timemodified' => time(),
        ];

        if ($existing) {
            $preddata->id = $existing->id;
            $DB->update_record('local_ei_predictions', $preddata);
        } else {
            $DB->insert_record('local_ei_predictions', $preddata);
        }

        return [
            'ei_score' => $ei_score,
            'lms_score' => $lms_score,
            'predicted_pct' => $predicted_pct,
            'performance_level' => $level,
            'insights' => $insights,
        ];
    }
}