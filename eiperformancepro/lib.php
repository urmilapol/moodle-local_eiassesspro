<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Adds the EI & Performance Predictor link to all course navigation menus.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_eiperformancepro_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context) {
    if (!isloggedin() || isguestuser() || $course->id <= 1) {
        return;
    }

    $url = new moodle_url('/local/eiperformancepro/index.php', ['courseid' => $course->id]);
    $navigation->add(
        get_string('pluginname', 'local_eiperformancepro'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'local_eiperformancepro',
        new pix_icon('i/report', '')
    );
}