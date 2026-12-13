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
 * Sends the contact form without leaving the page: the form posted by amd/src/form.js, answered in JSON.
 *
 * It is a script of the plugin and not a web service because visitors without an account use it: the web services
 * that work without login run without the session, and the form needs it (sesskey, time the form was shown, rate
 * limit). It processes the form exactly as index.php does.
 *
 * Answer: status 'sent' with html (the confirmation), 'invalid' with errors (field => message) or 'rejected' with
 * message.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

// The plugin may be symlinked into Moodle: see index.php. Login is optional: anyone can ask for information.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require((is_file(__DIR__ . '/../../config.php') || empty($_SERVER['DOCUMENT_ROOT'])) ? __DIR__ . '/../../config.php' :
    rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php');

use local_slxdcontact\local\submission;

$PAGE->set_context(\core\context\system::instance());
$PAGE->set_url(new \core\url('/local/slxdcontact/ajax.php'));

$standalone = optional_param('local_slxdcontact_standalone', false, PARAM_BOOL);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !confirm_sesskey()) {
    // An expired session (the page was open for a long time) or a request that does not come from the form.
    $result = submission::rejected('error_session');
} else {
    $user = submission::get_user();
    $result = submission::process(submission::create_form($user), $user) ?? submission::rejected('error_session');
}

echo $OUTPUT->header();
$response = ['status' => $result->status];
if ($result->status === submission::STATUS_SENT) {
    $response['html'] = submission::render_confirmation($result, $standalone);
} else if ($result->status === submission::STATUS_INVALID) {
    $response['errors'] = (object) $result->errors;
} else {
    $response['message'] = $result->message;
}
echo json_encode($response);
