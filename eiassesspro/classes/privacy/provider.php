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
 * Privacy API provider for local_eiassesspro.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_eiassesspro\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Privacy API provider for local_eiassesspro.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe metadata stored in plugin database tables.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_eiassesspro_ei', [
            'userid' => 'privacy:metadata:userid',
            'courseid' => 'privacy:metadata:courseid',
            'selfawareness' => 'privacy:metadata:selfawareness',
            'selfregulation' => 'privacy:metadata:selfregulation',
            'motivation' => 'privacy:metadata:motivation',
            'empathy' => 'privacy:metadata:empathy',
            'socialskills' => 'privacy:metadata:socialskills',
            'overall_ei' => 'privacy:metadata:overall_ei',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:ei');

        $collection->add_database_table('local_eiassesspro_pr', [
            'userid' => 'privacy:metadata:userid',
            'courseid' => 'privacy:metadata:courseid',
            'ei_score' => 'privacy:metadata:ei_score',
            'lms_engagement_score' => 'privacy:metadata:lms_engagement_score',
            'predicted_grade_pct' => 'privacy:metadata:predicted_grade_pct',
            'performance_level' => 'privacy:metadata:performance_level',
            'insights' => 'privacy:metadata:insights',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:pr');

        return $collection;
    }

    /**
     * Get contexts containing data for a given user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {local_eiassesspro_pr} p ON p.courseid = ctx.instanceid AND ctx.contextlevel = :ctxlevel
                 WHERE p.userid = :userid";
        $contextlist->add_from_sql($sql, ['ctxlevel' => CONTEXT_COURSE, 'userid' => $userid]);

        $eisql = "SELECT DISTINCT ctx.id
                    FROM {context} ctx
                    JOIN {local_eiassesspro_ei} e ON e.courseid = ctx.instanceid AND ctx.contextlevel = :ctxlevel
                   WHERE e.userid = :userid";
        $contextlist->add_from_sql($eisql, ['ctxlevel' => CONTEXT_COURSE, 'userid' => $userid]);

        return $contextlist;
    }

    /**
     * Get users with data within a specific context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        $sql = "SELECT userid FROM {local_eiassesspro_pr} WHERE courseid = :courseid";
        $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);

        $eisql = "SELECT userid FROM {local_eiassesspro_ei} WHERE courseid = :courseid";
        $userlist->add_from_sql('userid', $eisql, ['courseid' => $context->instanceid]);
    }

    /**
     * Export user data (both EI scores and predictions) for approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_COURSE) {
                $assessments = $DB->get_records('local_eiassesspro_ei', [
                    'userid' => $userid,
                    'courseid' => $context->instanceid,
                ], 'timecreated ASC');

                $preds = $DB->get_records('local_eiassesspro_pr', [
                    'userid' => $userid,
                    'courseid' => $context->instanceid,
                ]);

                \core_privacy\local\request\writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_eiassesspro')],
                    (object)[
                        'ei_assessments' => array_values($assessments),
                        'predictions' => array_values($preds),
                    ]
                );
            }
        }
    }

    /**
     * Delete all plugin user data in a given context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_COURSE) {
            $DB->delete_records('local_eiassesspro_ei', ['courseid' => $context->instanceid]);
            $DB->delete_records('local_eiassesspro_pr', ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Delete plugin data for a single user across approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_COURSE) {
                $DB->delete_records('local_eiassesspro_ei', ['userid' => $userid, 'courseid' => $context->instanceid]);
                $DB->delete_records('local_eiassesspro_pr', ['userid' => $userid, 'courseid' => $context->instanceid]);
            }
        }
    }

    /**
     * Delete plugin data for multiple users in a single context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        $userids = $userlist->get_userids();
        if (!empty($userids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $inparams['courseid'] = $context->instanceid;
            $DB->delete_records_select('local_eiassesspro_ei', "courseid = :courseid AND userid $insql", $inparams);
            $DB->delete_records_select('local_eiassesspro_pr', "courseid = :courseid AND userid $insql", $inparams);
        }
    }
}

