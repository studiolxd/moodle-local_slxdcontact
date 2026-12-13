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
 * Courses a request can be about: the published entries of local_slxdcatalogue when it is installed, or the visible
 * courses of the site.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class courses {
    /**
     * Whether the catalogue plugin is installed.
     *
     * @return bool
     */
    public static function has_catalogue(): bool {
        return class_exists(\local_slxdcatalogue\catalogue::class) && get_config('local_slxdcatalogue', 'version');
    }

    /**
     * Courses for the menu of the form.
     *
     * @return string[] Course id => name.
     */
    public static function get_options(): array {
        global $DB;
        $options = [];
        if (self::has_catalogue()) {
            foreach (\local_slxdcatalogue\catalogue::get_entries() as $entry) {
                $options[$entry->id] = $entry->fullname;
            }
            return $options;
        }
        $records = $DB->get_records_select(
            'course',
            'id <> :siteid AND visible = 1',
            ['siteid' => SITEID],
            'sortorder',
            'id, fullname'
        );
        foreach ($records as $record) {
            $options[(int) $record->id] = format_string(
                $record->fullname,
                true,
                ['context' => \core\context\course::instance($record->id)]
            );
        }
        return $options;
    }

    /**
     * Address of the public page of a course: its catalogue page, or the course itself.
     *
     * @param int $courseid
     * @return string
     */
    public static function get_url(int $courseid): string {
        if (self::has_catalogue() && ($entry = \local_slxdcatalogue\catalogue::get_entry($courseid))) {
            return \local_slxdcatalogue\catalogue::get_url($entry)->out(false);
        }
        return (new \core\url('/course/view.php', ['id' => $courseid]))->out(false);
    }
}
