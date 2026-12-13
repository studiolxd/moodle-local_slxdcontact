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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_slxdcontact\local\request;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(provider::class)]
/**
 * Tests of the privacy provider.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider_test extends provider_testcase {
    /** @var \stdClass User with a request sent logged in. */
    private \stdClass $user;

    /** @var \stdClass User with a request sent without a session, with their email address. */
    private \stdClass $visitor;

    /** @var \stdClass User without requests. */
    private \stdClass $other;

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->user = $generator->create_user(['email' => 'user@example.com']);
        $this->visitor = $generator->create_user(['email' => 'Visitor@example.com']);
        $this->other = $generator->create_user(['email' => 'other@example.com']);
        $now = time();
        foreach (
            [
            ['userid' => $this->user->id, 'email' => 'user@example.com', 'message' => 'Logged in'],
            ['userid' => 0, 'email' => 'visitor@example.com', 'message' => 'Without a session'],
            ['userid' => 0, 'email' => 'stranger@example.com', 'message' => 'Someone else'],
            ] as $record
        ) {
            $DB->insert_record(request::TABLE, (object) ($record + ['name' => 'Name', 'lang' => 'en',
                'timecreated' => $now, 'timemodified' => $now]));
        }
    }

    /**
     * The metadata lists the table and the emails.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new \core_privacy\local\metadata\collection('local_slxdcontact'))
            ->get_collection();
        $this->assertCount(2, $items);
    }

    /**
     * Users have the system context when they sent a request, logged in or with their email address.
     */
    public function test_get_contexts_and_users(): void {
        $system = \core\context\system::instance();
        $this->assertEquals([$system->id], provider::get_contexts_for_userid($this->user->id)->get_contextids());
        $this->assertEquals([$system->id], provider::get_contexts_for_userid($this->visitor->id)->get_contextids());
        $this->assertSame([], provider::get_contexts_for_userid($this->other->id)->get_contextids());

        $userlist = new userlist($system, 'local_slxdcontact');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        sort($ids);
        $this->assertEquals([$this->user->id, $this->visitor->id], $ids);
    }

    /**
     * The requests of a user are exported.
     */
    public function test_export_user_data(): void {
        $system = \core\context\system::instance();
        $this->export_context_data_for_user($this->visitor->id, $system, 'local_slxdcontact');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_slxdcontact')]);
        $this->assertCount(1, $data->requests);
        $this->assertSame('Without a session', $data->requests[0]->message);
    }

    /**
     * Deleting the data of a user deletes only their requests.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $system = \core\context\system::instance();
        provider::delete_data_for_user(new approved_contextlist($this->visitor, 'local_slxdcontact', [$system->id]));
        $this->assertSame(2, $DB->count_records(request::TABLE));
        $this->assertFalse($DB->record_exists(request::TABLE, ['email' => 'visitor@example.com']));

        provider::delete_data_for_users(new approved_userlist($system, 'local_slxdcontact', [$this->user->id]));
        $this->assertSame(['stranger@example.com'], array_values($DB->get_fieldset(request::TABLE, 'email')));

        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records(request::TABLE));
    }
}
