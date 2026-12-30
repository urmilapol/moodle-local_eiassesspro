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
 * Main interface for Emotional Intelligence & Performance Predictor Pro.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('courseid', 0, PARAM_INT);

require_login();
if (isguestuser()) {
    throw new require_login_exception('Guests cannot access this page.');
}

// Fetch up to 10 visible courses where the current user holds a relevant capability.
$candidatecourses = $DB->get_records_select(
    'course',
    'id > 1 AND visible = 1',
    null,
    'sortorder ASC, fullname ASC',
    'id, fullname, shortname',
    0,
    50
);

$courselist = [];
$viewablecourseids = [];

foreach ($candidatecourses as $c) {
    $cctx = context_course::instance((int)$c->id);
    $hasview = has_capability('local/eiassesspro:viewpredictions', $cctx, $USER);
    $hastake = has_capability('local/eiassesspro:takeassessment', $cctx, $USER);
    if ($hasview || $hastake) {
        $courselist[(int)$c->id] = $c;
        if ($hasview) {
            $viewablecourseids[] = (int)$c->id;
        }
        if (count($courselist) >= 10) {
            break;
        }
    }
}

// Explicitly check the requested course ID even if it falls outside the first 50 site courses.
if ($courseid > 1 && !isset($courselist[$courseid])) {
    $requestedcourse = $DB->get_record('course', ['id' => $courseid], 'id, fullname, shortname, visible');
    if ($requestedcourse) {
        $reqctx = context_course::instance($courseid);
        $canseecourse = !empty($requestedcourse->visible) ||
            has_capability('moodle/course:viewhiddencourses', $reqctx, $USER);
        if ($canseecourse) {
            $hasview = has_capability('local/eiassesspro:viewpredictions', $reqctx, $USER);
            $hastake = has_capability('local/eiassesspro:takeassessment', $reqctx, $USER);
            if ($hasview || $hastake) {
                $courselist[$courseid] = $requestedcourse;
                if ($hasview) {
                    $viewablecourseids[] = $courseid;
                }
            }
        }
    }
}

if ($courseid <= 0 && !empty($courselist)) {
    $courseid = (int)array_key_first($courselist);
}

$pageurl = new moodle_url('/local/eiassesspro/index.php', $courseid > 0 ? ['courseid' => $courseid] : []);
$PAGE->set_url($pageurl);

if ($courseid > 0) {
    $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
    require_login($course);
    $context = context_course::instance($courseid);
    $PAGE->set_context($context);
    $PAGE->set_heading(format_string($course->fullname));
} else {
    $context = context_system::instance();
    $PAGE->set_context($context);
    $PAGE->set_heading(get_string('pluginname', 'local_eiassesspro'));
}

$PAGE->set_title(get_string('pluginname', 'local_eiassesspro'));

echo $OUTPUT->header();

if ($courseid <= 0 || empty($courselist)) {
    echo $OUTPUT->notification(get_string('nocoursesavailable', 'local_eiassesspro'), 'info');
    echo $OUTPUT->footer();
    exit;
}

if (count($courselist) > 1) {
    $selectoptions = [];
    foreach ($courselist as $cid => $cobj) {
        $selectoptions[$cid] = format_string($cobj->fullname);
    }
    $selecturl = new moodle_url('/local/eiassesspro/index.php');
    $courseselect = new single_select($selecturl, 'courseid', $selectoptions, $courseid, null, 'courseform');
    $courseselect->set_label(get_string('activecourse', 'local_eiassesspro'));
    echo $OUTPUT->render($courseselect);
}

$canview = has_capability('local/eiassesspro:viewpredictions', $context);
$cantake = has_capability('local/eiassesspro:takeassessment', $context);

if ($canview) {
    echo $OUTPUT->heading(get_string('multisummaryheading', 'local_eiassesspro'), 3);

    $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
    $sql = "SELECT p.*, u.email, {$namefields}
              FROM {local_eiassesspro_pr} p
              JOIN {user} u ON u.id = p.userid
             WHERE p.courseid = :courseid
          ORDER BY p.predicted_grade_pct ASC";
    $predictions = $DB->get_records_sql($sql, ['courseid' => $courseid]);

    // Restrict multi-course summary and cohort table strictly to actively enrolled students.
    $enrolledstudents = [];
    foreach ($predictions as $p) {
        $uid = (int)$p->userid;
        if (!isset($enrolledstudents[$uid]) && is_enrolled($context, $uid, '', true)) {
            $enrolledstudents[$uid] = $p;
        }
    }

    if (empty($enrolledstudents)) {
        echo $OUTPUT->notification(get_string('nomultirecords', 'local_eiassesspro'), 'info');
    } else {
        $summarytable = new html_table();
        $summarytable->head = [
            get_string('col_student', 'local_eiassesspro'),
            get_string('col_coursestracked', 'local_eiassesspro'),
            get_string('col_avgei', 'local_eiassesspro'),
            get_string('col_avglms', 'local_eiassesspro'),
            get_string('col_avgpred', 'local_eiassesspro'),
            get_string('col_remark', 'local_eiassesspro'),
        ];

        foreach ($enrolledstudents as $st) {
            $summary = \local_eiassesspro\predictor::get_overall_student_summary(
                (int)$st->userid,
                $viewablecourseids,
                10
            );
            $summarytable->data[] = [
                fullname($st),
                $summary['coursecount'],
                $summary['avg_ei'],
                $summary['avg_lms'],
                html_writer::tag('strong', $summary['avg_predicted_pct'] . '%'),
                s($summary['remark']),
            ];
        }

        echo html_writer::table($summarytable);
    }

    echo $OUTPUT->heading(get_string('cohortheading', 'local_eiassesspro'), 3);

    if (empty($enrolledstudents)) {
        echo $OUTPUT->notification(get_string('nopredictions', 'local_eiassesspro'), 'info');
    } else {
        $table = new html_table();
        $table->head = [
            get_string('col_student', 'local_eiassesspro'),
            get_string('col_eiscore', 'local_eiassesspro'),
            get_string('col_lmsscore', 'local_eiassesspro'),
            get_string('col_predgrade', 'local_eiassesspro'),
            get_string('col_predlevel', 'local_eiassesspro'),
            get_string('col_insights', 'local_eiassesspro'),
        ];
        foreach ($enrolledstudents as $p) {
            $decoded = json_decode($p->insights, true);
            $insightslist = is_array($decoded) ? implode('<br>• ', array_map('s', $decoded)) : '';
            $table->data[] = [
                fullname($p),
                $p->ei_score,
                $p->lms_engagement_score,
                $p->predicted_grade_pct . '%',
                html_writer::tag('strong', s($p->performance_level)),
                $insightslist ? '• ' . $insightslist : '-',
            ];
        }
        echo html_writer::table($table);
    }
}

if ($cantake) {
    echo $OUTPUT->heading(get_string('checkinheading', 'local_eiassesspro'), 3);

    $mform = new \local_eiassesspro\form\ei_survey_form(null, ['courseid' => $courseid]);
    $mform->set_data(['courseid' => $courseid]);

    if ($data = $mform->get_data()) {
        $result = \local_eiassesspro\predictor::save_assessment_and_predict((int)$USER->id, $courseid, $data);
        $overall = \local_eiassesspro\predictor::get_overall_student_summary((int)$USER->id, [$courseid], 10);

        echo $OUTPUT->notification(get_string('profileupdated', 'local_eiassesspro'), 'success');
        echo html_writer::start_div('alert alert-info');
        echo html_writer::tag('h4', get_string('readinesssummary', 'local_eiassesspro'));
        echo html_writer::tag(
            'p',
            '<strong>' . get_string('compositeeiscore', 'local_eiassesspro') . '</strong> ' .
            $result['ei_score'] . ' / 100'
        );
        echo html_writer::tag(
            'p',
            '<strong>' . get_string('lmsengagementscore', 'local_eiassesspro') . '</strong> ' .
            $result['lms_score'] . ' / 100'
        );
        echo html_writer::tag(
            'p',
            '<strong>' . get_string('predictedtier', 'local_eiassesspro') . '</strong> ' .
            s($result['performance_level']) . ' (' . $result['predicted_pct'] . '%)'
        );
        if (!empty($result['insights'])) {
            echo html_writer::alist($result['insights']);
        }
        if ($overall['coursecount'] > 0) {
            echo html_writer::empty_tag('hr');
            echo html_writer::tag('h5', get_string('allcourseaverage', 'local_eiassesspro', $overall['coursecount']));
            echo html_writer::tag(
                'p',
                '<strong>' . get_string('averagepredictedscore', 'local_eiassesspro') . '</strong> ' .
                $overall['avg_predicted_pct'] . '% | <strong>' .
                get_string('overallremarklabel', 'local_eiassesspro') . '</strong> ' .
                s($overall['remark'])
            );
        }
        echo html_writer::end_div();
    } else {
        $mform->display();
    }
}

echo $OUTPUT->footer();
