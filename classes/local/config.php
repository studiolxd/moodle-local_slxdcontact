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

namespace local_slxdcontact\local;

/**
 * Settings of the contact form, with their defaults.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class config {
    /** @var string The field is not in the form. */
    public const FIELD_HIDDEN = 'hidden';
    /** @var string The field is in the form and can be left empty. */
    public const FIELD_OPTIONAL = 'optional';
    /** @var string The field is in the form and must be filled in. */
    public const FIELD_REQUIRED = 'required';

    /** @var array Optional fields of the form and their default mode. */
    public const FIELDS = [
        'phone' => self::FIELD_OPTIONAL,
        'organisation' => self::FIELD_HIDDEN,
        'message' => self::FIELD_REQUIRED,
    ];

    /** @var array Default values of the other settings. */
    public const DEFAULTS = [
        'recipients' => '',
        'intro' => '',
        'showcourses' => 1,
        'privacyurl' => '',
        'marketingconsent' => 0,
        'sendconfirmation' => 1,
        'storerequests' => 1,
        'retention' => 12,
        'mintime' => 5,
        'ratelimit' => 5,
    ];

    /**
     * A setting, or its default when it was never saved.
     *
     * @param string $name
     * @return mixed
     */
    public static function get(string $name): mixed {
        $value = get_config('local_slxdcontact', $name);
        if ($value === false) {
            return self::DEFAULTS[$name] ?? (self::FIELDS[str_replace('field_', '', $name)] ?? null);
        }
        return $value;
    }

    /**
     * Mode of an optional field.
     *
     * @param string $field Key of {@see self::FIELDS}.
     * @return string One of the FIELD_ constants.
     */
    public static function get_field_mode(string $field): string {
        $mode = (string) self::get('field_' . $field);
        return in_array($mode, [self::FIELD_HIDDEN, self::FIELD_OPTIONAL, self::FIELD_REQUIRED], true) ? $mode :
            self::FIELDS[$field];
    }

    /**
     * Email addresses that receive the requests: the setting or, when it is empty, the support contact of the site.
     *
     * @return string[]
     */
    public static function get_recipients(): array {
        $addresses = array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) self::get('recipients'))));
        $addresses = array_values(array_unique(array_filter($addresses, 'validate_email')));
        if (!$addresses) {
            $support = \core_user::get_support_user();
            if (!empty($support->email) && validate_email($support->email)) {
                $addresses = [$support->email];
            }
        }
        return $addresses;
    }

    /**
     * Address of the privacy policy: the setting or, when it is empty, the policies of the site.
     *
     * @return string|null Null when there is none.
     */
    public static function get_privacy_url(): ?string {
        global $CFG;
        $url = trim((string) self::get('privacyurl'));
        if ($url !== '') {
            return str_starts_with($url, '/') ? (new \core\url($url))->out(false) : $url;
        }
        if (($CFG->sitepolicyhandler ?? '') === 'tool_policy') {
            return (new \core\url('/admin/tool/policy/viewall.php'))->out(false);
        }
        if (!empty($CFG->sitepolicy)) {
            return $CFG->sitepolicy;
        }
        return null;
    }
}
