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

use local_slxdcontact\form\contact_form;
use local_slxdcontact\local\antispam;
use local_slxdcontact\local\request;
use local_slxdcontact\local\submission;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(api::class)]
#[CoversClass(submission::class)]
#[CoversClass(contact_form::class)]
/**
 * Tests of the embedded form and of the processing shared by the contact page and the AJAX endpoint.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class embed_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $PAGE;
        parent::setUp();
        $this->resetAfterTest();
        set_config('forcelogin', 0);
        // The checks of local_slxdbotguard (signed timer, Turnstile) have their own tests.
        set_config('protect' . contact_form::BOTGUARD_FORM, 0, 'local_slxdbotguard');
        $PAGE->set_context(\core\context\system::instance());
        $PAGE->set_url(new \core\url('/local/landing/index.php', ['page' => 'home']));
    }

    /**
     * The embedded form posts to the contact page, keeps the page it is on and starts the filling time.
     */
    public function test_render_form(): void {
        global $PAGE, $SESSION;
        $course = $this->create_published_course();
        unset($SESSION->local_slxdcontact_started);

        $html = api::render_form(['courseid' => $course->id, 'id' => 'contacto']);

        $this->assertStringContainsString('id="contacto"', $html);
        $this->assertStringContainsString('data-region="local_slxdcontact-form"', $html);
        $this->assertMatchesRegularExpression('~<form[^>]+action="[^"]*/local/slxdcontact/index\.php"~', $html);
        $this->assertStringContainsString('name="' . antispam::HONEYPOT . '"', $html);
        $this->assertStringContainsString('value="/local/landing/index.php?page=home"', $html);
        $this->assertNotEmpty($SESSION->local_slxdcontact_started);
        $this->assertStringContainsString('local_slxdcontact/form', $PAGE->requires->get_end_code());
        $this->assertMatchesRegularExpression('~<option value="' . $course->id . '" selected~', $html);
    }

    /**
     * Without a courseid option, the course comes from the address of the page.
     */
    public function test_render_form_courseid_parameter(): void {
        $course = $this->create_published_course();
        $_GET['courseid'] = $course->id;
        $html = api::render_form();
        unset($_GET['courseid']);
        $this->assertMatchesRegularExpression('~<option value="' . $course->id . '" selected~', $html);
        $this->assertStringContainsString('id="' . api::DEFAULT_ID . '"', $html);
    }

    /**
     * Unknown options and invalid ids are refused.
     */
    public function test_render_form_invalid_options(): void {
        $this->expectException(\coding_exception::class);
        api::render_form(['course' => 2]);
    }

    /**
     * Processing: not submitted, errors by field, anti-spam and a sent request.
     */
    public function test_process(): void {
        global $DB, $SESSION;
        $sink = $this->redirectEmails();
        $data = [
            'name' => 'Ana Visitor',
            'email' => 'ana@example.com',
            'courseid' => 0,
            'message' => 'I would like to know more.',
            'privacyconsent' => 1,
            'returnurl' => '/local/landing/index.php',
        ];

        $this->assertNull(submission::process(submission::create_form(null), null));

        contact_form::mock_submit(['name' => ''] + $data);
        $result = submission::process(submission::create_form(null), null);
        $this->assertSame(submission::STATUS_INVALID, $result->status);
        $this->assertSame(get_string('required_name', 'local_slxdcontact'), $result->errors['name']);

        $SESSION->local_slxdcontact_started = time();
        contact_form::mock_submit($data);
        $result = submission::process(submission::create_form(null), null);
        $this->assertSame(submission::STATUS_REJECTED, $result->status);
        $this->assertSame(get_string('error_toofast', 'local_slxdcontact'), $result->message);

        $SESSION->local_slxdcontact_started = time() - 60;
        contact_form::mock_submit($data + [antispam::HONEYPOT => 'https://spam.example']);
        $result = submission::process(submission::create_form(null), null);
        $this->assertSame(get_string('error_spam', 'local_slxdcontact'), $result->message);
        $this->assertSame(0, $DB->count_records(request::TABLE));

        contact_form::mock_submit($data);
        $result = submission::process(submission::create_form(null), null);
        $this->assertSame(submission::STATUS_SENT, $result->status);
        $this->assertSame(1, $DB->count_records(request::TABLE));
        $this->assertStringEndsWith('/local/landing/index.php', $result->origin);
        $this->assertFalse(isset($SESSION->local_slxdcontact_started));
        $this->assertCount(2, $sink->get_messages());

        $html = submission::render_confirmation($result, false);
        $this->assertStringContainsString('ana@example.com', $html);
        $this->assertStringNotContainsString('btn-primary', $html);
        $this->assertStringContainsString('btn-primary', submission::render_confirmation($result, true));
    }

    /**
     * Creates a course of the menu: published in local_slxdcatalogue, or visible when the catalogue is not installed.
     *
     * @return \stdClass
     */
    private function create_published_course(): \stdClass {
        $record = ['fullname' => 'Rise course'];
        if (local\courses::has_catalogue()) {
            $record['customfield_' . \local_slxdcatalogue\local\fields::shortname('publish')] = 1;
        }
        $course = $this->getDataGenerator()->create_course($record);
        $this->assertArrayHasKey($course->id, local\courses::get_options());
        return $course;
    }
}
