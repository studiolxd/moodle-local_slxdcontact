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
 * Contact page: form to ask for information, about a course or in general. It is available without logging in.
 *
 * Parameters: courseid (course to preselect) and returnurl (page of the site the person came from).
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The plugin may be symlinked into Moodle: __DIR__ then resolves outside the web root, so config.php is loaded from the
// document root when it is not next to the plugin. Login is optional: anyone can ask for information.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require((is_file(__DIR__ . '/../../config.php') || empty($_SERVER['DOCUMENT_ROOT'])) ? __DIR__ . '/../../config.php' :
    rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php');

use local_slxdcontact\form\contact_form;
use local_slxdcontact\local\antispam;
use local_slxdcontact\local\config;
use local_slxdcontact\local\courses;
use local_slxdcontact\local\request;

$courseid = optional_param('courseid', 0, PARAM_INT);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

// Page the person came from: the returnurl parameter or, failing that, the referer when it belongs to this site.
if ($returnurl === '') {
    $referer = clean_param(get_local_referer(false), PARAM_LOCALURL);
    if ($referer !== '' && !str_contains($referer, '/local/slxdcontact/')) {
        $returnurl = $referer;
    }
}

$PAGE->set_context(\core\context\system::instance());
$PAGE->set_url(new \core\url('/local/slxdcontact/index.php', $courseid ? ['courseid' => $courseid] : []));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pagetitle', 'local_slxdcontact'));
$PAGE->set_heading(get_string('pagetitle', 'local_slxdcontact'));
$PAGE->navbar->add(get_string('pagetitle', 'local_slxdcontact'), $PAGE->url);

$user = (isloggedin() && !isguestuser()) ? $USER : null;
$courseoptions = config::get('showcourses') ? courses::get_options() : [];
$form = new contact_form(null, ['user' => $user, 'courses' => $courseoptions]);
$form->set_data([
    'returnurl' => $returnurl,
    'courseid' => isset($courseoptions[$courseid]) ? $courseid : 0,
]);

$antispam = antispam::from_config();
$now = time();
if (!$form->is_submitted() || empty($SESSION->local_slxdcontact_started)) {
    $SESSION->local_slxdcontact_started = $now;
}

$error = null;
if ($form->is_submitted() && ($data = $form->get_data())) {
    $keys = antispam::keys((int) ($user->id ?? 0), getremoteaddr(''), session_id());
    if (antispam::is_honeypot_filled(optional_param(antispam::HONEYPOT, '', PARAM_RAW))) {
        $error = 'error_spam';
    } else if (!$user && $antispam->is_too_fast((int) $SESSION->local_slxdcontact_started, $now)) {
        $error = 'error_toofast';
    } else if ($antispam->is_rate_limited($keys, $now)) {
        $error = 'error_ratelimit';
    } else {
        $origin = $data->returnurl !== '' ? (new \core\url($data->returnurl))->out(false) : '';
        $request = request::submit($data, $user, $origin);
        $antispam->record($keys, $now);
        unset($SESSION->local_slxdcontact_started);
        if (!$request->sent && !$request->id) {
            $error = 'error_notsent';
        } else {
            echo $OUTPUT->header();
            echo $OUTPUT->render_from_template('local_slxdcontact/confirmation', [
                'message' => get_string('confirmation', 'local_slxdcontact', s($request->email)),
                'continueurl' => ($origin !== '' ? new \core\url($origin) : new \core\url('/'))->out(false),
            ]);
            echo $OUTPUT->footer();
            exit;
        }
    }
}

$intro = (string) config::get('intro');
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_slxdcontact/page', [
    'intro' => $intro !== '' ? format_text($intro, FORMAT_HTML, ['context' => \core\context\system::instance()]) : '',
    'error' => $error ? get_string($error, 'local_slxdcontact') : '',
    'form' => $form->render(),
]);
echo $OUTPUT->footer();
