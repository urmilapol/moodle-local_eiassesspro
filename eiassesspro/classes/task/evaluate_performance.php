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

namespace local_eiassesspro\task;

//defined('MOODLE_INTERNAL') || die();

/**
 * Scheduled task to refresh student academic performance predictions.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class evaluate_performance extends \core\task\scheduled_task {

    /**
     * Return task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'local_eiassesspro');
    }

    /**
     * Execute task to recalculate predictions for existing assessment pairs.
     */
    public function execute() {
        global $DB;

        $pairs = $DB->get_records_sql("SELECT DISTINCT userid, courseid FROM {local_eiassesspro_ei}");
        foreach ($pairs as $pair) {
            \local_eiassesspro\predictor::predict_academic_performance((int)$pair->userid, (int)$pair->courseid);
        }
    }
}
