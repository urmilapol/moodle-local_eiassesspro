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
 * Course backup definition for local_eiassesspro.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

//defined('MOODLE_INTERNAL') || die();

/**
 * Provides course-level backup elements for local_eiassesspro.
 */
class backup_local_eiassesspro_plugin extends backup_local_plugin {

    /**
     * Define course plugin structure for EI assessments and predictions.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element();

        $userinfo = $this->get_setting_value('users');
        if (!$userinfo) {
            return $plugin;
        }

        $pluginwrapper = new backup_nested_element($this->get_recommended_name());

        $eiassessments = new backup_nested_element('eiassessments');
        $eiassessment = new backup_nested_element('eiassessment', ['id'], [
            'userid',
            'courseid',
            'selfawareness',
            'selfregulation',
            'motivation',
            'empathy',
            'socialskills',
            'overall_ei',
            'timecreated',
        ]);

        $predictions = new backup_nested_element('predictions');
        $prediction = new backup_nested_element('prediction', ['id'], [
            'userid',
            'courseid',
            'ei_score',
            'lms_engagement_score',
            'predicted_grade_pct',
            'performance_level',
            'insights',
            'timemodified',
        ]);

        $plugin->add_child($pluginwrapper);
        $pluginwrapper->add_child($eiassessments);
        $eiassessments->add_child($eiassessment);

        $pluginwrapper->add_child($predictions);
        $predictions->add_child($prediction);

        $eiassessment->set_source_table('local_eiassesspro_ei', [
            'courseid' => backup::VAR_COURSEID,
        ]);
        $prediction->set_source_table('local_eiassesspro_pr', [
            'courseid' => backup::VAR_COURSEID,
        ]);

        $eiassessment->annotate_ids('user', 'userid');
        $prediction->annotate_ids('user', 'userid');

        return $plugin;
    }
}
