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
     * Execute task to recalculate predictions for all student-course pairs.
     */
    public function execute() {
        global $DB;

        // Use a unique composite key as the first column so multi-course students are not overwritten.
        $sql = "SELECT " . $DB->sql_concat('ei.userid', "'_'", 'ei.courseid') . " AS pairkey,
                       ei.userid,
                       ei.courseid
                  FROM {local_eiassesspro_ei} ei
                  JOIN {course} c ON c.id = ei.courseid
                  JOIN {user} u ON u.id = ei.userid
                 WHERE c.id > 1
                   AND u.deleted = 0
              GROUP BY ei.userid, ei.courseid, c.id, u.id";

        $pairs = $DB->get_recordset_sql($sql);
        foreach ($pairs as $pair) {
            try {
                \local_eiassesspro\predictor::predict_academic_performance(
                    (int)$pair->userid,
                    (int)$pair->courseid
                );
            } catch (\Throwable $e) {
                mtrace(
                    "local_eiassesspro: failed to refresh prediction for user {$pair->userid} " .
                    "in course {$pair->courseid}: " . $e->getMessage()
                );
            }
        }
        $pairs->close();
    }
}
