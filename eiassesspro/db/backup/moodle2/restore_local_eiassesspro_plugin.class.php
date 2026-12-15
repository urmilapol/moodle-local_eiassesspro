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
 * Course restore definition for local_eiassesspro.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

//defined('MOODLE_INTERNAL') || die();

/**
 * Restores course-level EI assessments and predictions for local_eiassesspro.
 */
class restore_local_eiassesspro_plugin extends restore_local_plugin {

    /**
     * Define restore paths for course plugin data.
     *
     * @return array
     */
    protected function define_course_plugin_structure() {
        $paths = [];

        $userinfo = $this->get_setting_value('userinfo');
        if (!$userinfo) {
            return $paths;
        }

        $paths[] = new restore_path_element('eiassessment', '/course/plugin_element/eiassessments/eiassessment');
        $paths[] = new restore_path_element('prediction', '/course/plugin_element/predictions/prediction');

        return $paths;
    }

    /**
     * Process a restored EI self-assessment record.
     *
     * @param stdClass|array $data
     */
    public function process_eiassessment($data) {
        global $DB;

        $data = (object)$data;
        $newuserid = (int)$this->get_mappingid('user', $data->userid);
        if ($newuserid <= 0) {
            return;
        }

        $record = (object)[
            'userid' => $newuserid,
            'courseid' => (int)$this->task->get_courseid(),
            'selfawareness' => (float)$data->selfawareness,
            'selfregulation' => (float)$data->selfregulation,
            'motivation' => (float)$data->motivation,
            'empathy' => (float)$data->empathy,
            'socialskills' => (float)$data->socialskills,
            'overall_ei' => (float)$data->overall_ei,
            'timecreated' => (int)$data->timecreated,
        ];

        $DB->insert_record('local_eiassesspro_ei', $record);
    }

    /**
     * Process a restored academic performance prediction record.
     *
     * @param stdClass|array $data
     */
    public function process_prediction($data) {
        global $DB;

        $data = (object)$data;
        $newuserid = (int)$this->get_mappingid('user', $data->userid);
        if ($newuserid <= 0) {
            return;
        }

        $targetcourseid = (int)$this->task->get_courseid();

        $record = (object)[
            'userid' => $newuserid,
            'courseid' => $targetcourseid,
            'ei_score' => (float)$data->ei_score,
            'lms_engagement_score' => (float)$data->lms_engagement_score,
            'predicted_grade_pct' => (float)$data->predicted_grade_pct,
            'performance_level' => (string)$data->performance_level,
            'insights' => $data->insights ?? null,
            'timemodified' => (int)$data->timemodified,
        ];

        $existing = $DB->get_record('local_eiassesspro_pr', [
            'userid' => $newuserid,
            'courseid' => $targetcourseid,
        ]);

        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('local_eiassesspro_pr', $record);
        } else {
            $DB->insert_record('local_eiassesspro_pr', $record);
        }
    }
}
