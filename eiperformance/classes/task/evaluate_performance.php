<?php
namespace local_eiperformance\task;

defined('MOODLE_INTERNAL') || die();

class evaluate_performance extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('taskevaluate', 'local_eiperformance');
    }

    public function execute() {
        global $DB;

        $courses = $DB->get_records_select('course', 'id > 1 AND visible = 1');
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            $students = get_enrolled_users($context, 'local/eiperformance:takeassessment');
            foreach ($students as $student) {
                \local_eiperformance\predictor::predict_academic_performance((int)$student->id, (int)$course->id);
            }
        }
    }
}