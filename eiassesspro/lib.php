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
 * Navigation hooks for local_eiassesspro.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

//defined('MOODLE_INTERNAL') || die();

/**
 * Adds the EI & Performance Predictor link to course navigation menus.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_eiassesspro_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context) {
    if (!isloggedin() || isguestuser() || $course->id <= 1) {
        return;
    }

    $canview = has_capability('local/eiassesspro:viewpredictions', $context);
    $cantake = has_capability('local/eiassesspro:takeassessment', $context);
    if (!$canview && !$cantake) {
        return;
    }

    $url = new moodle_url('/local/eiassesspro/index.php', ['courseid' => $course->id]);
    $navigation->add(
        get_string('pluginname', 'local_eiassesspro'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'local_eiassesspro',
        new pix_icon('i/report', '')
    );
}
