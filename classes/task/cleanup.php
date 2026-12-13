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

namespace local_slxdcontact\task;

use local_slxdcontact\local\config;
use local_slxdcontact\local\request;

/**
 * Deletes the requests older than the retention period.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    #[\Override]
    public function get_name() {
        return get_string('task_cleanup', 'local_slxdcontact');
    }

    #[\Override]
    public function execute() {
        global $DB;
        $months = (int) config::get('retention');
        if ($months <= 0) {
            return;
        }
        $before = (new \DateTimeImmutable('@' . time()))->modify("-{$months} months")->getTimestamp();
        $count = $DB->count_records_select(request::TABLE, 'timecreated < :before', ['before' => $before]);
        if ($count) {
            $DB->delete_records_select(request::TABLE, 'timecreated < :before', ['before' => $before]);
            mtrace("Deleted {$count} contact requests older than {$months} months.");
        }
    }
}
