<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Adds the EI & Performance Predictor link to all course navigation menus.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_eiperformance_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context) {
    if (!isloggedin() || isguestuser() || $course->id <= 1) {
        return;
    }

    $url = new moodle_url('/local/eiperformance/index.php', ['courseid' => $course->id]);
    $navigation->add(
        get_string('pluginname', 'local_eiperformance'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'local_eiperformance',
        new pix_icon('i/report', '')
    );
}