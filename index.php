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

use local_slxdcontact\api;
use local_slxdcontact\local\submission;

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

// The form posts here from this page and, without JavaScript, from the pages that embed it (api::render_form()).
$user = submission::get_user();
$form = submission::create_form($user, $courseid, $returnurl);
submission::start($form);
$result = submission::process($form, $user);

if ($result && $result->status === submission::STATUS_SENT) {
    echo $OUTPUT->header();
    echo submission::render_confirmation($result, true);
    echo $OUTPUT->footer();
    exit;
}

echo $OUTPUT->header();
echo submission::render(
    $form,
    api::DEFAULT_ID,
    true,
    ($result && $result->status === submission::STATUS_REJECTED) ? $result->message : '',
    true
);
echo $OUTPUT->footer();
