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

/**
 * Requests sent with the contact form: list with filters, details, status, deletion and download.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The plugin may be symlinked into Moodle: __DIR__ then resolves outside the web root, so config.php is loaded from the
// document root when it is not next to the plugin.
require((is_file(__DIR__ . '/../../config.php') || empty($_SERVER['DOCUMENT_ROOT'])) ? __DIR__ . '/../../config.php' :
    rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_slxdcontact\local\courses;
use local_slxdcontact\local\request;
use local_slxdcontact\output\requests_table;

$id = optional_param('id', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$status = optional_param('status', -1, PARAM_INT);
$courseid = optional_param('courseid', -1, PARAM_INT);
$search = optional_param('search', '', PARAM_TEXT);
$download = optional_param('download', '', PARAM_ALPHA);

admin_externalpage_setup('local_slxdcontact_requests');
$context = \core\context\system::instance();
$canmanage = has_capability('local/slxdcontact:managerequests', $context);
$listurl = new \core\url('/local/slxdcontact/requests.php');

if ($id) {
    $record = $DB->get_record(request::TABLE, ['id' => $id], '*', MUST_EXIST);
    $requesturl = new \core\url($listurl, ['id' => $id]);

    if ($action === 'status' && confirm_sesskey()) {
        require_capability('local/slxdcontact:managerequests', $context);
        $newstatus = $status === request::STATUS_HANDLED ? request::STATUS_HANDLED : request::STATUS_PENDING;
        $DB->update_record(request::TABLE, (object) ['id' => $id, 'status' => $newstatus, 'timemodified' => time()]);
        redirect(optional_param('return', '', PARAM_ALPHA) === 'view' ? $requesturl : $listurl);
    }
    if ($action === 'delete') {
        require_capability('local/slxdcontact:managerequests', $context);
        if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
            $DB->delete_records(request::TABLE, ['id' => $id]);
            redirect(
                $listurl,
                get_string('requestdeleted', 'local_slxdcontact'),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('deleteconfirm', 'local_slxdcontact', s($record->name)),
            new \core\url($requesturl, ['action' => 'delete', 'confirm' => 1, 'sesskey' => sesskey()]),
            $requesturl
        );
        echo $OUTPUT->footer();
        exit;
    }

    $PAGE->navbar->add(s($record->name), $requesturl);
    $handled = (int) $record->status === request::STATUS_HANDLED;
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_slxdcontact/request', [
        'name' => $record->name,
        'email' => $record->email,
        'phone' => (string) $record->phone,
        'organisation' => (string) $record->organisation,
        'course' => $record->courseid ? (string) $record->coursename : get_string('generalrequest', 'local_slxdcontact'),
        'courseurl' => $record->courseid ? courses::get_url((int) $record->courseid) : '',
        'message' => (string) $record->message,
        'marketingconsent' => get_string($record->marketingconsent ? 'yes' : 'no'),
        'pageurl' => (string) $record->pageurl,
        'profileurl' => $record->userid ? (new \core\url('/user/profile.php', ['id' => $record->userid]))->out(false) : '',
        'date' => userdate($record->timecreated),
        'lang' => $record->lang,
        'status' => get_string($handled ? 'statushandled' : 'statuspending', 'local_slxdcontact'),
        'handled' => $handled,
        'replyurl' => 'mailto:' . rawurlencode($record->email) . '?subject=' .
            rawurlencode(get_string('replysubject', 'local_slxdcontact', $record->courseid ? $record->coursename :
                format_string($SITE->fullname))),
        'canmanage' => $canmanage,
        'statusurl' => (new \core\url($requesturl, ['action' => 'status', 'status' => $handled ? request::STATUS_PENDING :
            request::STATUS_HANDLED, 'return' => 'view', 'sesskey' => sesskey()]))->out(false),
        'statuslabel' => get_string($handled ? 'markpending' : 'markhandled', 'local_slxdcontact'),
        'deleteurl' => (new \core\url($requesturl, ['action' => 'delete']))->out(false),
        'backurl' => $listurl->out(false),
    ]);
    echo $OUTPUT->footer();
    exit;
}

$filters = ['status' => $status, 'courseid' => $courseid, 'search' => $search];
$baseurl = new \core\url($listurl, array_filter($filters, fn($value) => $value !== -1 && $value !== ''));
$table = new requests_table($baseurl, $filters, $canmanage, $download);
if ($table->is_downloading()) {
    $table->out(0, false);
    exit;
}

// Courses that have requests, for the filter.
$coursesmenu = [];
foreach (
    $DB->get_records_sql('SELECT courseid, MAX(coursename) AS coursename FROM {' . request::TABLE . '}
        WHERE courseid > 0 GROUP BY courseid ORDER BY MAX(coursename)') as $row
) {
    $coursesmenu[] = ['value' => $row->courseid, 'label' => $row->coursename, 'selected' => $row->courseid == $courseid];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_slxdcontact/requests_filters', [
    'action' => $listurl->out(false),
    'search' => $search,
    'statuses' => [
        ['value' => -1, 'label' => get_string('all'), 'selected' => $status < 0],
        ['value' => request::STATUS_PENDING, 'label' => get_string('statuspending', 'local_slxdcontact'),
            'selected' => $status === request::STATUS_PENDING],
        ['value' => request::STATUS_HANDLED, 'label' => get_string('statushandled', 'local_slxdcontact'),
            'selected' => $status === request::STATUS_HANDLED],
    ],
    'courses' => array_merge([
        ['value' => -1, 'label' => get_string('all'), 'selected' => $courseid < 0],
        ['value' => 0, 'label' => get_string('generalrequest', 'local_slxdcontact'), 'selected' => $courseid === 0],
    ], $coursesmenu),
    'reseturl' => $listurl->out(false),
]);
$table->out(50, true);
echo $OUTPUT->footer();
