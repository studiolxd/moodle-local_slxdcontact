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

use local_slxdcontact\form\contact_form;

/**
 * What the contact page, the embedded form and the AJAX endpoint share: building, rendering and processing the form.
 *
 * The form always posts to index.php, so it works without JavaScript wherever it is shown; with JavaScript it is sent
 * to ajax.php, which processes it the same way and answers in JSON.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class submission {
    /** @var string The request was sent: {@see self::process()} result has the request. */
    public const STATUS_SENT = 'sent';

    /** @var string The form has errors: the result has them by field. */
    public const STATUS_INVALID = 'invalid';

    /** @var string The request was refused (anti-spam, rate limit) or could not be sent: the result has the message. */
    public const STATUS_REJECTED = 'rejected';

    /**
     * Returns the person who sends the request: the logged in user, or null for a visitor or a guest.
     *
     * @return \stdClass|null
     */
    public static function get_user(): ?\stdClass {
        global $USER;
        return (isloggedin() && !isguestuser()) ? $USER : null;
    }

    /**
     * Builds the form, which posts to index.php.
     *
     * @param \stdClass|null $user Logged in user, or null.
     * @param int $courseid Course to preselect; ignored when it is not in the menu.
     * @param string $returnurl Local address of the page the person is on, or ''.
     * @return contact_form
     */
    public static function create_form(?\stdClass $user, int $courseid = 0, string $returnurl = ''): contact_form {
        $courseoptions = config::get('showcourses') ? courses::get_options() : [];
        $form = new contact_form(
            new \core\url('/local/slxdcontact/index.php'),
            ['user' => $user, 'courses' => $courseoptions]
        );
        $form->set_data([
            'returnurl' => $returnurl,
            'courseid' => isset($courseoptions[$courseid]) ? $courseid : 0,
        ]);
        return $form;
    }

    /**
     * Notes when the form was shown, for the minimum filling time.
     *
     * Call it when the form is shown, not when it is submitted: {@see self::process()} keeps the time of a form
     * that comes back with errors.
     *
     * @param contact_form $form
     */
    public static function start(contact_form $form): void {
        global $SESSION;
        if (!$form->is_submitted() || empty($SESSION->local_slxdcontact_started)) {
            $SESSION->local_slxdcontact_started = time();
        }
    }

    /**
     * Processes a submitted form: validation, anti-spam and sending.
     *
     * @param contact_form $form
     * @param \stdClass|null $user Logged in user, or null.
     * @return \stdClass|null Null when the form was not submitted; otherwise status (a STATUS_* constant), errors
     *     (field => message, for STATUS_INVALID), message (for STATUS_REJECTED), request and origin (for STATUS_SENT).
     */
    public static function process(contact_form $form, ?\stdClass $user): ?\stdClass {
        global $SESSION;

        if (!$form->is_submitted()) {
            return null;
        }
        $data = $form->get_data();
        if (!$data) {
            return (object) ['status' => self::STATUS_INVALID, 'errors' => $form->get_errors()];
        }

        $antispam = antispam::from_config();
        $now = time();
        $keys = antispam::keys((int) ($user->id ?? 0), getremoteaddr(''), session_id());
        $error = null;
        if (antispam::is_honeypot_filled(optional_param(antispam::HONEYPOT, '', PARAM_RAW))) {
            $error = 'error_spam';
        } else if (!$user && $antispam->is_too_fast((int) ($SESSION->local_slxdcontact_started ?? $now), $now)) {
            $error = 'error_toofast';
        } else if ($antispam->is_rate_limited($keys, $now)) {
            $error = 'error_ratelimit';
        }
        if ($error) {
            return self::rejected($error);
        }

        $origin = $data->returnurl !== '' ? (new \core\url($data->returnurl))->out(false) : '';
        $request = request::submit($data, $user, $origin);
        $antispam->record($keys, $now);
        unset($SESSION->local_slxdcontact_started);
        if (!$request->sent && !$request->id) {
            return self::rejected('error_notsent');
        }
        return (object) ['status' => self::STATUS_SENT, 'request' => $request, 'origin' => $origin];
    }

    /**
     * Result of a refused request.
     *
     * @param string $error String of the message.
     * @return \stdClass
     */
    public static function rejected(string $error): \stdClass {
        return (object) ['status' => self::STATUS_REJECTED, 'message' => get_string($error, 'local_slxdcontact')];
    }

    /**
     * Renders the form, with its introduction and the error of the last submission, and sets up its JavaScript.
     *
     * Call it before the page footer is printed: the JavaScript is added to the page.
     *
     * @param contact_form $form
     * @param string $id Id of the element that wraps the form, the anchor to link to it.
     * @param bool $intro Whether to show the introduction set in the plugin.
     * @param string $error Error of the last submission, or ''.
     * @param bool $standalone Whether it is the contact page: then the confirmation links back to where the person
     *     came from, instead of staying where the form was.
     * @return string HTML.
     */
    public static function render(
        contact_form $form,
        string $id,
        bool $intro = false,
        string $error = '',
        bool $standalone = false
    ): string {
        global $OUTPUT, $PAGE;

        $introtext = $intro ? (string) config::get('intro') : '';
        $PAGE->requires->js_call_amd('local_slxdcontact/form', 'init', [
            $id,
            (new \core\url('/local/slxdcontact/ajax.php'))->out(false),
            $standalone,
            get_string('error_connection', 'local_slxdcontact'),
        ]);
        return $OUTPUT->render_from_template('local_slxdcontact/form', [
            'id' => $id,
            'intro' => $introtext !== '' ?
                format_text($introtext, FORMAT_HTML, ['context' => \core\context\system::instance()]) : '',
            'error' => $error,
            'form' => $form->render(),
        ]);
    }

    /**
     * Renders the confirmation of a sent request.
     *
     * @param \stdClass $result Result of {@see self::process()} with STATUS_SENT.
     * @param bool $continue Whether to add a button back to the page the person came from (or the home page).
     * @return string HTML.
     */
    public static function render_confirmation(\stdClass $result, bool $continue): string {
        global $OUTPUT;
        return $OUTPUT->render_from_template('local_slxdcontact/confirmation', [
            'message' => get_string('confirmation', 'local_slxdcontact', s($result->request->email)),
            'continueurl' => $continue ?
                ($result->origin !== '' ? new \core\url($result->origin) : new \core\url('/'))->out(false) : '',
        ]);
    }
}
