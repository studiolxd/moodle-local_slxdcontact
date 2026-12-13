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

use local_slxdcontact\local\submission;

/**
 * Public API of the plugin, for other plugins and themes.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class api {
    /** @var string Default id of the element that wraps an embedded form. */
    public const DEFAULT_ID = 'local-slxdcontact';

    /** @var array<string, mixed> Options of {@see self::render_form()} and their defaults. */
    private const OPTIONS = [
        'courseid' => null,
        'returnurl' => '',
        'id' => self::DEFAULT_ID,
        'intro' => false,
    ];

    /**
     * Returns the HTML of the contact form, to embed it in any page of the site.
     *
     * It is the same form as the contact page, with the same anti-spam, and it is sent the same way: without leaving
     * the page (errors next to each field, the confirmation in place of the form) or, without JavaScript, to the
     * contact page. Links with a data-local-slxdcontact-courseid attribute choose that course and take the person to
     * the form. One form per page.
     *
     * Call it before the page footer is printed: the form adds its JavaScript to the page.
     *
     * @param array $options
     *     - courseid (int|null): course to preselect; null takes the courseid parameter of the page address
     *       (?courseid=17#local-slxdcontact), 0 none. Ignored when it is not in the course menu.
     *     - returnurl (string): local address of the page, kept with the request and used to go back after sending
     *       without JavaScript; '' is the current page.
     *     - id (string): id of the element that wraps the form, the anchor to link to it.
     *     - intro (bool): whether to show the introduction set in the plugin.
     * @return string HTML.
     */
    public static function render_form(array $options = []): string {
        global $PAGE;

        $unknown = array_diff_key($options, self::OPTIONS);
        if ($unknown) {
            throw new \coding_exception('Unknown options of render_form(): ' . implode(', ', array_keys($unknown)));
        }
        $options += self::OPTIONS;
        $id = clean_param((string) $options['id'], PARAM_ALPHANUMEXT);
        if ($id === '') {
            throw new \coding_exception('The id option of render_form() must be letters, digits, - or _.');
        }

        $courseid = $options['courseid'] ?? optional_param('courseid', 0, PARAM_INT);
        $returnurl = clean_param((string) $options['returnurl'], PARAM_LOCALURL);
        if ($returnurl === '' && $PAGE->has_set_url()) {
            $returnurl = $PAGE->url->out_as_local_url(false);
        }

        $form = submission::create_form(submission::get_user(), (int) $courseid, $returnurl);
        submission::start($form);
        return submission::render($form, $id, (bool) $options['intro']);
    }
}
