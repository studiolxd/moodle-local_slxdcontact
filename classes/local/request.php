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

use local_slxdcontact\event\request_created;

/**
 * A request sent with the form: it is stored, sent to the team by email (replying answers the person), acknowledged to
 * the person and announced with an event.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request {
    /** @var string Database table of the requests. */
    public const TABLE = 'local_slxdcontact_request';

    /** @var int Pending request. */
    public const STATUS_PENDING = 0;
    /** @var int Handled request. */
    public const STATUS_HANDLED = 1;

    /**
     * Processes a request.
     *
     * @param \stdClass $data Data of the form: name, email, phone, organisation, courseid, message, marketingconsent.
     * @param \stdClass|null $user Logged in user, whose name and email are used.
     * @param string $pageurl Page of the site the person came from.
     * @return \stdClass The request, with id (0 when requests are not stored) and sent (whether the team got it).
     */
    public static function submit(\stdClass $data, ?\stdClass $user, string $pageurl = ''): \stdClass {
        global $DB;
        $now = time();
        $courses = config::get('showcourses') ? courses::get_options() : [];
        $courseid = (int) ($data->courseid ?? 0);
        if (!isset($courses[$courseid])) {
            $courseid = 0;
        }
        $request = (object) [
            'userid' => $user ? (int) $user->id : 0,
            'courseid' => $courseid,
            'coursename' => $courseid ? $courses[$courseid] : null,
            'name' => $user ? fullname($user) : trim((string) $data->name),
            'email' => $user ? $user->email : trim((string) $data->email),
            'phone' => trim((string) ($data->phone ?? '')),
            'organisation' => trim((string) ($data->organisation ?? '')),
            'message' => trim((string) ($data->message ?? '')),
            'marketingconsent' => config::get('marketingconsent') && !empty($data->marketingconsent) ? 1 : 0,
            'pageurl' => $pageurl !== '' ? $pageurl : null,
            'lang' => current_language(),
            'status' => self::STATUS_PENDING,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $request->id = config::get('storerequests') ? (int) $DB->insert_record(self::TABLE, $request) : 0;

        $request->sent = self::send_to_team($request);
        if (config::get('sendconfirmation')) {
            self::send_confirmation($request, $user);
        }

        request_created::create([
            'context' => \core\context\system::instance(),
            'relateduserid' => $request->userid ?: null,
            'other' => [
                'requestid' => $request->id,
                'courseid' => $request->courseid,
                'marketingconsent' => (bool) $request->marketingconsent,
            ],
        ])->trigger();

        return $request;
    }

    /**
     * Sends the whole request to the recipients, in the default language of the site. Replying answers the person.
     *
     * @param \stdClass $request
     * @return bool Whether at least one recipient got it.
     */
    public static function send_to_team(\stdClass $request): bool {
        global $CFG, $SITE;
        $recipients = config::get_recipients();
        if (!$recipients) {
            return false;
        }
        $previouslang = force_current_language($CFG->lang);
        try {
            $subject = $request->courseid ?
                get_string('emailteam_subjectcourse', 'local_slxdcontact', $request->coursename) :
                get_string('emailteam_subject', 'local_slxdcontact', $request->name);
            [$text, $html] = self::render_team_email($request);
        } finally {
            force_current_language($previouslang);
        }

        $from = \core_user::get_noreply_user();
        $from->firstname = $request->name;
        $from->lastname = '';
        $sent = false;
        $sitename = format_string($SITE->fullname, true, ['context' => \core\context\system::instance()]);
        foreach ($recipients as $address) {
            $to = clone \core_user::get_support_user();
            $to->email = $address;
            $to->firstname = $sitename;
            $to->lastname = '';
            $to->mailformat = 1;
            $sent = email_to_user($to, $from, $subject, $text, $html, '', '', true, $request->email, $request->name)
                || $sent;
        }
        return $sent;
    }

    /**
     * Text and HTML of the email to the team.
     *
     * @param \stdClass $request
     * @return string[] Text and HTML.
     */
    public static function render_team_email(\stdClass $request): array {
        global $OUTPUT;
        $rows = [];
        $add = function (string $label, string $value, string $url = '') use (&$rows): void {
            if ($value !== '') {
                $rows[] = ['label' => $label, 'value' => $value, 'url' => $url, 'hasurl' => $url !== ''];
            }
        };
        $add(get_string('name', 'local_slxdcontact'), $request->name);
        $add(get_string('email', 'local_slxdcontact'), $request->email, 'mailto:' . $request->email);
        $add(get_string('phone', 'local_slxdcontact'), $request->phone, $request->phone !== '' ?
            'tel:' . preg_replace('/[^0-9+]/', '', $request->phone) : '');
        $add(get_string('organisation', 'local_slxdcontact'), $request->organisation);
        $add(
            get_string('course', 'local_slxdcontact'),
            (string) $request->coursename,
            $request->courseid ? courses::get_url($request->courseid) : ''
        );
        $add(get_string('marketingconsent_short', 'local_slxdcontact'), $request->marketingconsent ? get_string('yes') :
            (config::get('marketingconsent') ? get_string('no') : ''));
        $add(get_string('pageurl', 'local_slxdcontact'), (string) $request->pageurl, (string) $request->pageurl);
        if ($request->userid) {
            $add(
                get_string('profile'),
                $request->name,
                (new \core\url('/user/profile.php', ['id' => $request->userid]))->out(false)
            );
        }
        $context = [
            'intro' => $request->courseid ?
                get_string('emailteam_introcourse', 'local_slxdcontact', $request->coursename) :
                get_string('emailteam_intro', 'local_slxdcontact'),
            'rows' => $rows,
            'message' => $request->message,
            'hasmessage' => $request->message !== '',
            'reply' => get_string('emailteam_reply', 'local_slxdcontact', $request->email),
            'requestsurl' => $request->id ? (new \core\url('/local/slxdcontact/requests.php'))->out(false) : '',
        ];
        $text = $context['intro'] . "\n\n";
        foreach ($rows as $row) {
            $text .= $row['label'] . ': ' . $row['value'] . ($row['hasurl'] && $row['url'] !== $row['value'] &&
                !str_starts_with($row['url'], 'mailto:') && !str_starts_with($row['url'], 'tel:') ? ' <' . $row['url'] . '>' : '')
                . "\n";
        }
        if ($context['hasmessage']) {
            $text .= "\n" . get_string('message', 'local_slxdcontact') . ":\n" . $request->message . "\n";
        }
        $text .= "\n" . $context['reply'] . "\n";
        return [$text, $OUTPUT->render_from_template('local_slxdcontact/email_team', $context)];
    }

    /**
     * Acknowledges the request to the person, in the language of the page.
     *
     * @param \stdClass $request
     * @param \stdClass|null $user Logged in user.
     * @return bool Whether it was sent.
     */
    public static function send_confirmation(\stdClass $request, ?\stdClass $user): bool {
        global $OUTPUT, $SITE;
        if ($user) {
            $to = $user;
        } else {
            $to = clone \core_user::get_noreply_user();
            $to->email = $request->email;
            $to->firstname = $request->name;
            $to->lastname = '';
            $to->mailformat = 1;
        }
        $sitename = format_string($SITE->fullname, true, ['context' => \core\context\system::instance()]);
        $a = (object) ['name' => $request->name, 'course' => (string) $request->coursename, 'site' => $sitename];
        $context = [
            'greeting' => get_string('emailconfirmation_greeting', 'local_slxdcontact', $a),
            'body' => $request->courseid ? get_string('emailconfirmation_bodycourse', 'local_slxdcontact', $a) :
                get_string('emailconfirmation_body', 'local_slxdcontact', $a),
            'courseurl' => $request->courseid ? courses::get_url($request->courseid) : '',
            'courselink' => $request->courseid ? get_string('emailconfirmation_courselink', 'local_slxdcontact', $a) : '',
            'message' => $request->message,
            'hasmessage' => $request->message !== '',
            'messagelabel' => get_string('emailconfirmation_message', 'local_slxdcontact'),
            'signature' => get_string('emailconfirmation_signature', 'local_slxdcontact', $a),
        ];
        $text = $context['greeting'] . "\n\n" . $context['body'] . "\n\n" . $context['signature'] . "\n\n";
        if ($context['courseurl']) {
            $text .= $context['courselink'] . ': ' . $context['courseurl'] . "\n\n";
        }
        if ($context['hasmessage']) {
            $text .= $context['messagelabel'] . "\n" . $request->message . "\n";
        }
        $html = $OUTPUT->render_from_template('local_slxdcontact/email_confirmation', $context);
        $subject = get_string('emailconfirmation_subject', 'local_slxdcontact', $a);
        $recipients = config::get_recipients();
        $from = \core_user::get_noreply_user();
        return (bool) email_to_user($to, $from, $subject, $text, $html, '', '', true, $recipients[0] ?? '', $sitename);
    }
}
