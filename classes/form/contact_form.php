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

namespace local_slxdcontact\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_slxdcontact\local\antispam;
use local_slxdcontact\local\config;

/**
 * Contact and information request form.
 *
 * Custom data:
 * - user (\stdClass|null): logged in user, whose name and email are shown but cannot be changed.
 * - courses (array): courses of the menu, id => name; empty to hide it.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class contact_form extends \moodleform {
    /** @var string Form id in local_slxdbotguard. */
    public const BOTGUARD_FORM = 'local_slxdcontact';

    /** @var int Maximum length of the message. */
    public const MESSAGE_MAXLENGTH = 5000;

    #[\Override]
    protected function definition() {
        global $OUTPUT;
        $mform = $this->_form;
        $user = $this->_customdata['user'] ?? null;
        $courses = $this->_customdata['courses'] ?? [];

        $mform->addElement('hidden', 'returnurl');
        $mform->setType('returnurl', PARAM_LOCALURL);

        if ($user) {
            $mform->addElement('static', 'namestatic', get_string('name', 'local_slxdcontact'), s(fullname($user)));
            $mform->addElement('static', 'emailstatic', get_string('email', 'local_slxdcontact'), s($user->email));
        } else {
            $mform->addElement(
                'text',
                'name',
                get_string('name', 'local_slxdcontact'),
                ['maxlength' => 255, 'size' => 40, 'autocomplete' => 'name']
            );
            $mform->setType('name', PARAM_TEXT);
            $mform->addRule('name', self::required_message('name'), 'required', null, 'client');
            $mform->addElement(
                'text',
                'email',
                get_string('email', 'local_slxdcontact'),
                ['maxlength' => 100, 'size' => 40, 'autocomplete' => 'email', 'inputmode' => 'email']
            );
            $mform->setType('email', PARAM_RAW_TRIMMED);
            $mform->addRule('email', self::required_message('email'), 'required', null, 'client');
        }

        $this->add_optional_text('phone', ['maxlength' => 50, 'size' => 20, 'autocomplete' => 'tel', 'inputmode' => 'tel']);
        $this->add_optional_text('organisation', ['maxlength' => 255, 'size' => 40, 'autocomplete' => 'organization']);

        if ($courses) {
            $mform->addElement(
                'select',
                'courseid',
                get_string('course', 'local_slxdcontact'),
                [0 => get_string('generalrequest', 'local_slxdcontact')] + $courses
            );
            $mform->setType('courseid', PARAM_INT);
        } else {
            $mform->addElement('hidden', 'courseid', 0);
            $mform->setType('courseid', PARAM_INT);
        }

        $messagemode = config::get_field_mode('message');
        if ($messagemode !== config::FIELD_HIDDEN) {
            $mform->addElement('textarea', 'message', get_string('message', 'local_slxdcontact'), ['rows' => 6, 'cols' => 60]);
            $mform->setType('message', PARAM_TEXT);
            if ($messagemode === config::FIELD_REQUIRED) {
                $mform->addRule('message', self::required_message('message'), 'required', null, 'client');
            }
        }

        $privacyurl = config::get_privacy_url();
        $mform->addElement('checkbox', 'privacyconsent', '', $privacyurl ?
            get_string('privacyconsent_link', 'local_slxdcontact', $privacyurl) :
            get_string('privacyconsent', 'local_slxdcontact'));
        $mform->addRule(
            'privacyconsent',
            get_string('privacyconsent_required', 'local_slxdcontact'),
            'required',
            null,
            'client'
        );
        if (config::get('marketingconsent')) {
            $mform->addElement('checkbox', 'marketingconsent', '', get_string('marketingconsent', 'local_slxdcontact'));
        }

        // Honeypot: hidden from people (visually and from assistive technologies); only bots fill it in.
        $mform->addElement('html', $OUTPUT->render_from_template('local_slxdcontact/honeypot', [
            'name' => antispam::HONEYPOT,
            'id' => 'id_' . antispam::HONEYPOT,
        ]));
        if (class_exists(\local_slxdbotguard\guard::class)) {
            \local_slxdbotguard\guard::extend_form($mform, self::BOTGUARD_FORM);
        }

        $this->add_action_buttons(false, get_string('send', 'local_slxdcontact'));
    }

    /**
     * Adds an optional text field, unless it is hidden.
     *
     * @param string $field Key of {@see config::FIELDS}.
     * @param array $attributes
     */
    private function add_optional_text(string $field, array $attributes): void {
        $mode = config::get_field_mode($field);
        if ($mode === config::FIELD_HIDDEN) {
            return;
        }
        $this->_form->addElement('text', $field, get_string($field, 'local_slxdcontact'), $attributes);
        $this->_form->setType($field, PARAM_TEXT);
        if ($mode === config::FIELD_REQUIRED) {
            $this->_form->addRule($field, self::required_message($field), 'required', null, 'client');
        }
    }

    /**
     * Returns the message of an empty required field, the same in the browser and on the server.
     *
     * @param string $field name, email, phone, organisation or message.
     * @return string
     */
    private static function required_message(string $field): string {
        return get_string('required_' . $field, 'local_slxdcontact');
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($this->_customdata['user'])) {
            if (trim($data['name'] ?? '') === '') {
                $errors['name'] = self::required_message('name');
            }
            $email = trim($data['email'] ?? '');
            if ($email === '') {
                $errors['email'] = self::required_message('email');
            } else if (!validate_email($email)) {
                $errors['email'] = get_string('invalidemail_field', 'local_slxdcontact');
            }
        }
        foreach (array_keys(config::FIELDS) as $field) {
            if (config::get_field_mode($field) === config::FIELD_REQUIRED && trim($data[$field] ?? '') === '') {
                $errors[$field] = self::required_message($field);
            }
        }
        if (\core_text::strlen($data['message'] ?? '') > self::MESSAGE_MAXLENGTH) {
            $errors['message'] = get_string('maximumchars', '', self::MESSAGE_MAXLENGTH);
        }
        if (empty($data['privacyconsent'])) {
            $errors['privacyconsent'] = get_string('privacyconsent_required', 'local_slxdcontact');
        }
        if (class_exists(\local_slxdbotguard\guard::class)) {
            $errors += \local_slxdbotguard\guard::validate_form(self::BOTGUARD_FORM, $data);
        }
        return $errors;
    }

    /**
     * Returns the errors of the last validation, by field.
     *
     * @return array<string, string>
     */
    public function get_errors(): array {
        return $this->_form->_errors;
    }
}
