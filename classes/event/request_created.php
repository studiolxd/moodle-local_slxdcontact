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

namespace local_slxdcontact\event;

/**
 * A contact or information request was sent with the form.
 *
 * Other: requestid (0 when requests are not stored), courseid (0 for a general request) and marketingconsent.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_created extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    #[\Override]
    public static function get_name() {
        return get_string('event_requestcreated', 'local_slxdcontact');
    }

    #[\Override]
    public function get_description() {
        $who = $this->relateduserid ? "The user with id '{$this->relateduserid}'" : 'A visitor';
        $about = !empty($this->other['courseid']) ? "about the course with id '{$this->other['courseid']}'" :
            'without a course';
        return "{$who} sent a contact request {$about}.";
    }

    #[\Override]
    public function get_url() {
        return new \core\url('/local/slxdcontact/requests.php');
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        foreach (['requestid', 'courseid', 'marketingconsent'] as $key) {
            if (!array_key_exists($key, $this->other ?? [])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    #[\Override]
    public static function get_other_mapping() {
        return ['requestid' => \core\event\base::NOT_MAPPED, 'courseid' => ['db' => 'course', 'restore' => 'course'],
            'marketingconsent' => \core\event\base::NOT_MAPPED];
    }
}
