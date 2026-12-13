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

namespace local_slxdcontact\output;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/tablelib.php');

use local_slxdcontact\local\request;

/**
 * Table of the requests, which can also be downloaded in any data format of the site.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class requests_table extends \table_sql {
    /** @var int Length of the message shown in the table. */
    private const MESSAGE_PREVIEW = 120;

    /** @var bool Whether the user can change and delete requests. */
    private bool $canmanage;

    /**
     * Constructor.
     *
     * @param \core\url $baseurl Page of the table, with the filters.
     * @param array $filters status (int, -1 for all), courseid (int, -1 for all), search (string).
     * @param bool $canmanage Whether the user can change and delete requests.
     * @param string $download Data format to download the table in, or empty to show it.
     */
    public function __construct(\core\url $baseurl, array $filters, bool $canmanage, string $download = '') {
        global $DB;
        parent::__construct('local_slxdcontact_requests');
        $this->canmanage = $canmanage;
        $this->is_downloading($download, 'contact-requests-' . date('Ymd'), get_string('requests', 'local_slxdcontact'));
        $this->show_download_buttons_at([TABLE_P_BOTTOM]);

        $columns = ['timecreated', 'name', 'email', 'phone', 'organisation', 'coursename', 'message', 'marketingconsent',
            'status'];
        $headers = [
            get_string('date'),
            get_string('name', 'local_slxdcontact'),
            get_string('email', 'local_slxdcontact'),
            get_string('phone', 'local_slxdcontact'),
            get_string('organisation', 'local_slxdcontact'),
            get_string('course', 'local_slxdcontact'),
            get_string('message', 'local_slxdcontact'),
            get_string('marketingconsent_short', 'local_slxdcontact'),
            get_string('status', 'local_slxdcontact'),
        ];
        if (!$this->is_downloading()) {
            $columns[] = 'actions';
            $headers[] = get_string('actions');
        }
        $this->define_columns($columns);
        $this->define_headers($headers);
        $this->define_baseurl($baseurl);
        $this->sortable(true, 'timecreated', SORT_DESC);
        $this->no_sorting('message');
        $this->no_sorting('actions');
        $this->collapsible(false);
        $this->set_attribute('class', 'generaltable local-slxdcontact-requests');

        $where = ['1 = 1'];
        $params = [];
        if (($filters['status'] ?? -1) >= 0) {
            $where[] = 'status = :status';
            $params['status'] = (int) $filters['status'];
        }
        if (($filters['courseid'] ?? -1) >= 0) {
            $where[] = 'courseid = :courseid';
            $params['courseid'] = (int) $filters['courseid'];
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $conditions = [];
            foreach (['name', 'email', 'organisation', 'phone'] as $i => $field) {
                $conditions[] = $DB->sql_like($field, ':search' . $i, false, false);
                $params['search' . $i] = '%' . $DB->sql_like_escape($search) . '%';
            }
            $where[] = '(' . implode(' OR ', $conditions) . ')';
        }
        $this->set_sql('*', '{' . request::TABLE . '}', implode(' AND ', $where), $params);
    }

    /**
     * Date of the request.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_timecreated(\stdClass $row): string {
        if ($this->is_downloading()) {
            return date('Y-m-d H:i', (int) $row->timecreated);
        }
        return userdate($row->timecreated, get_string('strftimedatetimeshort', 'core_langconfig'));
    }

    /**
     * Name, linked to the details (and to the profile of the user, when there is one).
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_name(\stdClass $row): string {
        if ($this->is_downloading()) {
            return $row->name;
        }
        return \html_writer::link(new \core\url('/local/slxdcontact/requests.php', ['id' => $row->id]), s($row->name));
    }

    /**
     * Email address.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_email(\stdClass $row): string {
        return $this->is_downloading() ? $row->email : \html_writer::link('mailto:' . $row->email, s($row->email));
    }

    /**
     * Course asked about.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_coursename(\stdClass $row): string {
        if (!$row->courseid) {
            return $this->is_downloading() ? '' : get_string('generalrequest', 'local_slxdcontact');
        }
        return $this->is_downloading() ? (string) $row->coursename : s($row->coursename);
    }

    /**
     * Message: whole when downloading, shortened in the table.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_message(\stdClass $row): string {
        $message = (string) $row->message;
        return $this->is_downloading() ? $message : s(shorten_text($message, self::MESSAGE_PREVIEW));
    }

    /**
     * Marketing consent.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_marketingconsent(\stdClass $row): string {
        return $row->marketingconsent ? get_string('yes') : get_string('no');
    }

    /**
     * Status.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_status(\stdClass $row): string {
        $handled = (int) $row->status === request::STATUS_HANDLED;
        $label = get_string($handled ? 'statushandled' : 'statuspending', 'local_slxdcontact');
        if ($this->is_downloading()) {
            return $label;
        }
        return \html_writer::span($label, 'badge ' . ($handled ? 'bg-success text-white' : 'bg-warning text-dark'));
    }

    /**
     * Actions: details, change the status and delete.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_actions(\stdClass $row): string {
        global $OUTPUT;
        $url = new \core\url('/local/slxdcontact/requests.php', ['id' => $row->id]);
        $actions = [$OUTPUT->action_icon($url, new \core\output\pix_icon('i/search', get_string('view')))];
        if ($this->canmanage) {
            $handled = (int) $row->status === request::STATUS_HANDLED;
            $actions[] = $OUTPUT->action_icon(
                new \core\url($url, ['action' => 'status', 'status' => $handled ? request::STATUS_PENDING :
                    request::STATUS_HANDLED, 'sesskey' => sesskey()]),
                new \core\output\pix_icon(
                    $handled ? 'i/reload' : 'i/checked',
                    get_string($handled ? 'markpending' : 'markhandled', 'local_slxdcontact')
                )
            );
            $actions[] = $OUTPUT->action_icon(
                new \core\url($url, ['action' => 'delete']),
                new \core\output\pix_icon('t/delete', get_string('delete'))
            );
        }
        return implode(' ', $actions);
    }

    /**
     * Phone, organisation and other plain values.
     *
     * @param string $column
     * @param \stdClass $row
     * @return string
     */
    public function other_cols($column, $row) {
        if (in_array($column, ['phone', 'organisation'], true)) {
            return $this->is_downloading() ? (string) $row->$column : s((string) $row->$column);
        }
        return null;
    }
}
