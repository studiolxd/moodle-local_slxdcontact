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

/**
 * Hook callbacks of local_slxdcontact.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Registers the form in local_slxdbotguard, which can then protect it (only when that plugin is installed).
     *
     * @param \local_slxdbotguard\hook\register_forms $hook
     */
    public static function register_forms(\local_slxdbotguard\hook\register_forms $hook): void {
        $hook->add_form(
            form\contact_form::BOTGUARD_FORM,
            new \lang_string('botguardform', 'local_slxdcontact'),
            new \lang_string('botguardform_desc', 'local_slxdcontact')
        );
    }
}
