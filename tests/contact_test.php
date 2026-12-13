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

namespace local_slxdcontact;

use local_slxdcontact\event\request_created;
use local_slxdcontact\form\contact_form;
use local_slxdcontact\local\antispam;
use local_slxdcontact\local\config;
use local_slxdcontact\local\courses;
use local_slxdcontact\local\request;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(config::class)]
#[CoversClass(antispam::class)]
#[CoversClass(courses::class)]
#[CoversClass(request::class)]
#[CoversClass(request_created::class)]
#[CoversClass(contact_form::class)]
#[CoversClass(hook_callbacks::class)]
#[CoversClass(task\cleanup::class)]
/**
 * Tests of the contact form: settings, anti-spam, requests, emails, form validation and clean-up.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contact_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // Other plugins of the site may turn it on when installed.
        set_config('forcelogin', 0);
    }

    /**
     * Data of a request sent by a visitor.
     *
     * @param array $overrides
     * @return \stdClass
     */
    private function get_data(array $overrides = []): \stdClass {
        return (object) ($overrides + [
            'name' => 'Ana Visitor',
            'email' => 'ana@example.com',
            'phone' => '+34 600 000 000',
            'organisation' => '',
            'courseid' => 0,
            'message' => 'I would like to know more.',
            'marketingconsent' => 1,
            'privacyconsent' => 1,
        ]);
    }

    /**
     * Settings fall back to their defaults and invalid field modes are ignored.
     */
    public function test_config_defaults(): void {
        $this->assertSame(config::FIELD_OPTIONAL, config::get_field_mode('phone'));
        $this->assertSame(config::FIELD_REQUIRED, config::get_field_mode('message'));
        set_config('field_phone', 'nonsense', 'local_slxdcontact');
        $this->assertSame(config::FIELD_OPTIONAL, config::get_field_mode('phone'));
        set_config('field_phone', config::FIELD_HIDDEN, 'local_slxdcontact');
        $this->assertSame(config::FIELD_HIDDEN, config::get_field_mode('phone'));
        unset_config('retention', 'local_slxdcontact');
        $this->assertSame(12, config::get('retention'));
    }

    /**
     * Recipients come from the setting, cleaned, or from the support contact.
     */
    public function test_recipients(): void {
        global $CFG;
        $CFG->supportemail = 'support@example.com';
        set_config('recipients', '', 'local_slxdcontact');
        $this->assertSame(['support@example.com'], config::get_recipients());
        set_config('recipients', 'a@example.com; b@example.com, not-an-email a@example.com', 'local_slxdcontact');
        $this->assertSame(['a@example.com', 'b@example.com'], config::get_recipients());
    }

    /**
     * The privacy address is the setting, made absolute, or the site policy.
     */
    public function test_privacy_url(): void {
        global $CFG;
        set_config('privacyurl', '', 'local_slxdcontact');
        $CFG->sitepolicy = '';
        $this->assertNull(config::get_privacy_url());
        $CFG->sitepolicy = 'https://example.com/policy';
        $this->assertSame('https://example.com/policy', config::get_privacy_url());
        set_config('privacyurl', '/privacy.php', 'local_slxdcontact');
        $this->assertSame($CFG->wwwroot . '/privacy.php', config::get_privacy_url());
    }

    /**
     * Honeypot, minimum time and rate limit.
     */
    public function test_antispam(): void {
        $this->assertFalse(antispam::is_honeypot_filled(' '));
        $this->assertTrue(antispam::is_honeypot_filled('https://spam.example'));

        $antispam = new antispam(2, 5);
        $this->assertTrue($antispam->is_too_fast(0, 1000));
        $this->assertTrue($antispam->is_too_fast(998, 1000));
        $this->assertFalse($antispam->is_too_fast(990, 1000));
        $this->assertFalse((new antispam(2, 0))->is_too_fast(0, 1000));

        $keys = antispam::keys(0, '192.0.2.1', 'session');
        $this->assertCount(2, $keys);
        $this->assertStringNotContainsString('192.0.2.1', implode('', $keys));
        $this->assertFalse($antispam->is_rate_limited($keys, 1000));
        $antispam->record($keys, 1000);
        $antispam->record($keys, 1001);
        $this->assertTrue($antispam->is_rate_limited($keys, 1002));
        $this->assertFalse($antispam->is_rate_limited($keys, 1002 + antispam::WINDOW));
        $this->assertFalse((new antispam(0, 0))->is_rate_limited($keys, 1002));
    }

    /**
     * A visitor's request is stored, sent to the team with Reply-To, acknowledged and announced.
     */
    public function test_submit_visitor(): void {
        global $DB;
        set_config('recipients', 'team@example.com', 'local_slxdcontact');
        set_config('marketingconsent', 1, 'local_slxdcontact');
        $course = $this->create_published_course('Rise course');

        $mails = $this->redirectEmails();
        $events = $this->redirectEvents();
        $request = request::submit($this->get_data(['courseid' => $course->id]), null, 'https://example.com/cursos/rise');

        $record = $DB->get_record(request::TABLE, ['id' => $request->id], '*', MUST_EXIST);
        $this->assertSame('Ana Visitor', $record->name);
        $this->assertSame('Rise course', $record->coursename);
        $this->assertEquals($course->id, $record->courseid);
        $this->assertEquals(1, $record->marketingconsent);
        $this->assertEquals(request::STATUS_PENDING, $record->status);
        $this->assertTrue($request->sent);

        $messages = $mails->get_messages();
        $this->assertCount(2, $messages);
        $team = $messages[0];
        $this->assertSame('team@example.com', $team->to);
        $this->assertStringContainsString('Rise course', $team->subject);
        $this->assertStringContainsString('Reply-To: "Ana Visitor" <ana@example.com>', $team->header);
        $this->assertStringContainsString('I would like to know more.', quoted_printable_decode($team->body));
        $this->assertSame('ana@example.com', $messages[1]->to);
        $this->assertSame(get_string('emailconfirmation_subject', 'local_slxdcontact'), $messages[1]->subject);

        $triggered = array_values(array_filter($events->get_events(), fn($e) => $e instanceof request_created));
        $this->assertCount(1, $triggered);
        $this->assertSame($request->id, $triggered[0]->other['requestid']);
        $this->assertEquals($course->id, $triggered[0]->other['courseid']);
        $this->assertTrue($triggered[0]->other['marketingconsent']);
    }

    /**
     * A logged in user's name and email are used, unknown courses and unasked consents are dropped, and nothing is
     * stored or acknowledged when those settings are off.
     */
    public function test_submit_user_settings_off(): void {
        global $DB;
        set_config('recipients', 'team@example.com', 'local_slxdcontact');
        set_config('marketingconsent', 0, 'local_slxdcontact');
        set_config('storerequests', 0, 'local_slxdcontact');
        set_config('sendconfirmation', 0, 'local_slxdcontact');
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Luis', 'lastname' => 'User',
            'email' => 'luis@example.com']);

        $mails = $this->redirectEmails();
        $request = request::submit(
            $this->get_data(['courseid' => 999999, 'name' => 'Fake', 'email' => 'fake@example.com']),
            $user
        );
        $this->assertSame(0, $request->id);
        $this->assertSame(0, $request->courseid);
        $this->assertSame(0, $request->marketingconsent);
        $this->assertSame('Luis User', $request->name);
        $this->assertSame('luis@example.com', $request->email);
        $this->assertSame(0, $DB->count_records(request::TABLE));
        $messages = $mails->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame('team@example.com', $messages[0]->to);
    }

    /**
     * The form validates the required fields according to the settings.
     */
    public function test_form_validation(): void {
        set_config('field_phone', config::FIELD_REQUIRED, 'local_slxdcontact');
        set_config('field_message', config::FIELD_OPTIONAL, 'local_slxdcontact');
        $form = new contact_form(null, ['user' => null, 'courses' => []]);
        $errors = $form->validation(['name' => ' ', 'email' => 'nope', 'phone' => '', 'message' => ''], []);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('phone', $errors);
        $this->assertArrayHasKey('privacyconsent', $errors);
        $this->assertArrayNotHasKey('message', $errors);
        // The same messages as the browser check (addRule), field by field.
        $this->assertSame(get_string('required_name', 'local_slxdcontact'), $errors['name']);
        $this->assertSame(get_string('invalidemail_field', 'local_slxdcontact'), $errors['email']);
        $this->assertSame(get_string('required_phone', 'local_slxdcontact'), $errors['phone']);
        $errors = $form->validation(['name' => 'Ana', 'email' => ' ', 'phone' => '1'], []);
        $this->assertSame(get_string('required_email', 'local_slxdcontact'), $errors['email']);

        $data = (array) $this->get_data(['message' => str_repeat('a', contact_form::MESSAGE_MAXLENGTH + 1)]);
        $errors = $form->validation($data, []);
        $this->assertSame(['message'], array_keys(array_intersect_key($errors, $data)));
    }

    /**
     * The form registers itself in local_slxdbotguard, when it is installed.
     */
    public function test_botguard_registration(): void {
        if (!class_exists(\local_slxdbotguard\guard::class)) {
            $this->markTestSkipped('local_slxdbotguard is not installed.');
        }
        $this->assertContains(contact_form::BOTGUARD_FORM, \local_slxdbotguard\guard::get_forms());
        $this->assertSame(
            get_string('botguardform', 'local_slxdcontact'),
            \local_slxdbotguard\guard::get_form_names()[contact_form::BOTGUARD_FORM][0]
        );
    }

    /**
     * The address of a course outside the catalogue is the course page.
     */
    public function test_course_url(): void {
        $course = $this->getDataGenerator()->create_course();
        $url = courses::get_url($course->id);
        $this->assertStringContainsString('/course/view.php?id=' . $course->id, $url);
    }

    /**
     * Old requests are deleted after the retention period, and kept forever with 0.
     */
    public function test_cleanup(): void {
        global $DB;
        $old = time() - 400 * DAYSECS;
        foreach ([$old, time()] as $time) {
            $DB->insert_record(request::TABLE, (object) ['name' => 'A', 'email' => 'a@example.com', 'lang' => 'en',
                'timecreated' => $time, 'timemodified' => $time]);
        }
        set_config('retention', 0, 'local_slxdcontact');
        (new task\cleanup())->execute();
        $this->assertSame(2, $DB->count_records(request::TABLE));

        set_config('retention', 12, 'local_slxdcontact');
        $this->expectOutputRegex('/Deleted 1 contact requests/');
        (new task\cleanup())->execute();
        $this->assertSame(1, $DB->count_records(request::TABLE));
    }

    /**
     * Creates a course published in local_slxdcatalogue, or a visible course when the catalogue is not installed.
     *
     * @param string $fullname
     * @return \stdClass
     */
    private function create_published_course(string $fullname): \stdClass {
        $record = ['fullname' => $fullname];
        if (courses::has_catalogue()) {
            $record['customfield_' . \local_slxdcatalogue\local\fields::shortname('publish')] = 1;
        }
        $course = $this->getDataGenerator()->create_course($record);
        $this->assertArrayHasKey($course->id, courses::get_options());
        return $course;
    }
}
