<?php
require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('courseid', 0, PARAM_INT);

require_login();
if (isguestuser()) {
    throw new require_login_exception('Guests cannot access this page.');
}

// Fetch up to 10 actual courses (excluding site home id = 1).
$courses = $DB->get_records_select(
    'course',
    'id > 1 AND visible = 1',
    null,
    'sortorder ASC, fullname ASC',
    'id, fullname, shortname',
    0,
    10
);

$courselist = [];
foreach ($courses as $c) {
    $courselist[(int)$c->id] = format_string($c->fullname);
}

// Default to the first available course if no courseid is supplied.
if ($courseid <= 0 && !empty($courselist)) {
    $courseid = (int)array_key_first($courselist);
}

$pageurl = new moodle_url('/local/eiperformancepro/index.php', $courseid > 0 ? ['courseid' => $courseid] : []);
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
    $PAGE->set_heading(get_string('pluginname', 'local_eiperformancepro'));
}

$PAGE->set_title(get_string('pluginname', 'local_eiperformancepro'));

echo $OUTPUT->header();

// Course switcher dropdown for up to 10 courses.
if (count($courselist) > 1) {
    $selecturl = new moodle_url('/local/eiperformancepro/index.php');
    $courseselect = new single_select($selecturl, 'courseid', $courselist, $courseid, null, 'courseform');
    $courseselect->set_label('Active Course: ');
    echo $OUTPUT->render($courseselect);
}

if ($courseid <= 0 || empty($courselist)) {
    echo $OUTPUT->notification('No visible courses found on this Moodle site.', 'info');
    echo $OUTPUT->footer();
    exit;
}

$canview = has_capability('local/eiperformancepro:viewpredictions', $context) || is_siteadmin($USER);
$cantake = has_capability('local/eiperformancepro:takeassessment', $context) || is_enrolled($context, $USER->id, '', true);

if ($canview) {
    echo $OUTPUT->heading('Cohort Emotional Intelligence & Academic Performance Predictions', 3);

    $sql = "SELECT p.*, u.firstname, u.lastname, u.email
              FROM {local_ei_predictions} p
              JOIN {user} u ON u.id = p.userid
             WHERE p.courseid = :courseid
          ORDER BY p.predicted_grade_pct ASC";
    $predictions = $DB->get_records_sql($sql, ['courseid' => $courseid]);

    if (empty($predictions)) {
        echo $OUTPUT->notification('No student assessments or predictions generated yet for this course.', 'info');
    } else {
        $table = new html_table();
        $table->head = ['Student', 'EI Score (/100)', 'LMS Engagement (/100)', 'Predicted Grade', 'Predicted Performance Level', 'Key EI Insights'];
        foreach ($predictions as $p) {
            $decoded = json_decode($p->insights, true);
            $insightslist = is_array($decoded) ? implode('<br>• ', $decoded) : '';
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
    echo $OUTPUT->heading('Emotional Intelligence & Study Readiness Check-In', 3);

    $mform = new \local_eiperformancepro\form\ei_survey_form(null, ['courseid' => $courseid]);
    $mform->set_data(['courseid' => $courseid]);

    if ($data = $mform->get_data()) {
        $result = \local_eiperformancepro\predictor::save_assessment_and_predict((int)$USER->id, $courseid, $data);

        echo $OUTPUT->notification('Your Emotional Intelligence profile has been updated!', 'success');
        echo html_writer::start_div('alert alert-info');
        echo html_writer::tag('h4', 'Your Academic Readiness Summary');
        echo html_writer::tag('p', '<strong>Composite EI Score:</strong> ' . $result['ei_score'] . ' / 100');
        echo html_writer::tag('p', '<strong>LMS Engagement Score:</strong> ' . $result['lms_score'] . ' / 100');
        echo html_writer::tag('p', '<strong>Predicted Academic Tier:</strong> ' . s($result['performance_level']) . ' (' . $result['predicted_pct'] . '%)');
        if (!empty($result['insights'])) {
            echo html_writer::alist($result['insights']);
        }
        echo html_writer::end_div();
    } else {
        $mform->display();
    }
}

echo $OUTPUT->footer();