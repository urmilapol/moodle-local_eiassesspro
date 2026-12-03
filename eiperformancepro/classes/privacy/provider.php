<?php
namespace local_eiperformancepro\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

defined('MOODLE_INTERNAL') || die();

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_ei_assessments', [
            'userid' => 'privacy:metadata',
            'overall_ei' => 'privacy:metadata',
        ], 'privacy:metadata');

        $collection->add_database_table('local_ei_predictions', [
            'userid' => 'privacy:metadata',
            'predicted_grade_pct' => 'privacy:metadata',
            'performance_level' => 'privacy:metadata',
        ], 'privacy:metadata');

        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {local_ei_predictions} p ON p.courseid = ctx.instanceid AND ctx.contextlevel = :ctxlevel
                 WHERE p.userid = :userid";
        $contextlist->add_from_sql($sql, ['ctxlevel' => CONTEXT_COURSE, 'userid' => $userid]);
        return $contextlist;
    }

    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        $sql = "SELECT userid FROM {local_ei_predictions} WHERE courseid = :courseid";
        $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_COURSE) {
                $preds = $DB->get_records('local_ei_predictions', [
                    'userid' => $userid,
                    'courseid' => $context->instanceid,
                ]);
                \core_privacy\local\request\writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_eiperformancepro')],
                    (object)['predictions' => $preds]
                );
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_COURSE) {
            $DB->delete_records('local_ei_assessments', ['courseid' => $context->instanceid]);
            $DB->delete_records('local_ei_predictions', ['courseid' => $context->instanceid]);
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_COURSE) {
                $DB->delete_records('local_ei_assessments', ['userid' => $userid, 'courseid' => $context->instanceid]);
                $DB->delete_records('local_ei_predictions', ['userid' => $userid, 'courseid' => $context->instanceid]);
            }
        }
    }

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
            $DB->delete_records_select('local_ei_assessments', "courseid = :courseid AND userid $insql", $inparams);
            $DB->delete_records_select('local_ei_predictions', "courseid = :courseid AND userid $insql", $inparams);
        }
    }
}