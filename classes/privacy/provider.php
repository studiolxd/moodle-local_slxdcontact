<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_slxdcontact\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_slxdcontact\local\request;

/**
 * Privacy provider of local_slxdcontact.
 *
 * The requests are stored in the system context. A request belongs to a user when it was sent with that user logged in
 * or, without a session, with the email address of the user.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(request::TABLE, [
            'userid' => 'privacy:metadata:request:userid',
            'courseid' => 'privacy:metadata:request:courseid',
            'name' => 'privacy:metadata:request:name',
            'email' => 'privacy:metadata:request:email',
            'phone' => 'privacy:metadata:request:phone',
            'organisation' => 'privacy:metadata:request:organisation',
            'message' => 'privacy:metadata:request:message',
            'marketingconsent' => 'privacy:metadata:request:marketingconsent',
            'pageurl' => 'privacy:metadata:request:pageurl',
            'timecreated' => 'privacy:metadata:request:timecreated',
        ], 'privacy:metadata:request');
        $collection->add_external_location_link('email', [
            'name' => 'privacy:metadata:email:name',
            'email' => 'privacy:metadata:email:email',
            'phone' => 'privacy:metadata:email:phone',
            'organisation' => 'privacy:metadata:email:organisation',
            'message' => 'privacy:metadata:email:message',
        ], 'privacy:metadata:email');
        return $collection;
    }

    /**
     * SQL condition of the requests of a user.
     *
     * @param int $userid
     * @return array SQL and parameters.
     */
    private static function user_condition(int $userid): array {
        global $DB;
        $email = (string) $DB->get_field('user', 'email', ['id' => $userid]);
        if ($email === '') {
            return ['userid = :userid', ['userid' => $userid]];
        }
        return ['(userid = :userid OR (userid = 0 AND ' . $DB->sql_equal('email', ':email', false, false) . '))',
            ['userid' => $userid, 'email' => $email]];
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        [$where, $params] = self::user_condition($userid);
        if ($DB->record_exists_select(request::TABLE, $where, $params)) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist): void {
        if (!$userlist->get_context() instanceof \core\context\system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {' . request::TABLE . '} WHERE userid > 0', []);
        $userlist->add_from_sql('id', 'SELECT u.id FROM {user} u JOIN {' . request::TABLE . '} r
            ON r.userid = 0 AND LOWER(r.email) = LOWER(u.email) WHERE u.deleted = 0', []);
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        if (!self::has_system_context($contextlist)) {
            return;
        }
        [$where, $params] = self::user_condition($contextlist->get_user()->id);
        $records = $DB->get_records_select(request::TABLE, $where, $params, 'timecreated, id');
        $requests = [];
        foreach ($records as $record) {
            $requests[] = (object) [
                'name' => $record->name,
                'email' => $record->email,
                'phone' => (string) $record->phone,
                'organisation' => (string) $record->organisation,
                'course' => (string) $record->coursename,
                'message' => (string) $record->message,
                'marketingconsent' => transform::yesno($record->marketingconsent),
                'pageurl' => (string) $record->pageurl,
                'timecreated' => transform::datetime($record->timecreated),
            ];
        }
        if ($requests) {
            writer::with_context(\core\context\system::instance())->export_data(
                [get_string('pluginname', 'local_slxdcontact')],
                (object) ['requests' => $requests]
            );
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \core\context\system) {
            $DB->delete_records(request::TABLE);
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        if (!self::has_system_context($contextlist)) {
            return;
        }
        [$where, $params] = self::user_condition($contextlist->get_user()->id);
        $DB->delete_records_select(request::TABLE, $where, $params);
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if (!$userlist->get_context() instanceof \core\context\system) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            [$where, $params] = self::user_condition($userid);
            $DB->delete_records_select(request::TABLE, $where, $params);
        }
    }

    /**
     * Whether the approved contexts include the system context.
     *
     * @param approved_contextlist $contextlist
     * @return bool
     */
    private static function has_system_context(approved_contextlist $contextlist): bool {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \core\context\system) {
                return true;
            }
        }
        return false;
    }
}
