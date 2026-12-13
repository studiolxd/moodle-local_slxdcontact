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
 * Admin settings of local_slxdcontact.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_slxdcontact\local\config;

defined('MOODLE_INTERNAL') || die();

$plugin = 'local_slxdcontact';
if ($hassiteconfig) {
    $settings = new admin_settingpage($plugin, new lang_string('pluginname', $plugin));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            "{$plugin}/pageheading",
            new lang_string('pageheading', $plugin),
            new lang_string('pageheading_desc', $plugin, (new moodle_url('/local/slxdcontact/index.php'))->out(false))
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/recipients",
            new lang_string('recipients', $plugin),
            new lang_string('recipients_desc', $plugin),
            config::DEFAULTS['recipients'],
            PARAM_RAW_TRIMMED,
            60
        ));
        $settings->add(new admin_setting_confightmleditor(
            "{$plugin}/intro",
            new lang_string('intro', $plugin),
            new lang_string('intro_desc', $plugin),
            config::DEFAULTS['intro']
        ));

        // Fields.
        $settings->add(new admin_setting_heading(
            "{$plugin}/fieldsheading",
            new lang_string('fieldsheading', $plugin),
            new lang_string('fieldsheading_desc', $plugin)
        ));
        $modes = [
            config::FIELD_HIDDEN => new lang_string('fieldhidden', $plugin),
            config::FIELD_OPTIONAL => new lang_string('fieldoptional', $plugin),
            config::FIELD_REQUIRED => new lang_string('fieldrequired', $plugin),
        ];
        foreach (config::FIELDS as $field => $default) {
            $settings->add(new admin_setting_configselect(
                "{$plugin}/field_{$field}",
                new lang_string($field, $plugin),
                '',
                $default,
                $modes
            ));
        }
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/showcourses",
            new lang_string('showcourses', $plugin),
            new lang_string('showcourses_desc', $plugin),
            config::DEFAULTS['showcourses']
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/privacyurl",
            new lang_string('privacyurl', $plugin),
            new lang_string('privacyurl_desc', $plugin),
            config::DEFAULTS['privacyurl'],
            PARAM_RAW_TRIMMED,
            60
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/marketingconsent",
            new lang_string('marketingconsent_setting', $plugin),
            new lang_string('marketingconsent_setting_desc', $plugin),
            config::DEFAULTS['marketingconsent']
        ));

        // Emails and storage.
        $settings->add(new admin_setting_heading("{$plugin}/dataheading", new lang_string('dataheading', $plugin), ''));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/sendconfirmation",
            new lang_string('sendconfirmation', $plugin),
            new lang_string('sendconfirmation_desc', $plugin),
            config::DEFAULTS['sendconfirmation']
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/storerequests",
            new lang_string('storerequests', $plugin),
            new lang_string('storerequests_desc', $plugin),
            config::DEFAULTS['storerequests']
        ));
        $retention = [0 => new lang_string('retentionforever', $plugin)];
        foreach ([1, 3, 6, 12, 24, 36] as $months) {
            $retention[$months] = new lang_string('nummonths', 'core', $months);
        }
        $settings->add(new admin_setting_configselect(
            "{$plugin}/retention",
            new lang_string('retention', $plugin),
            new lang_string('retention_desc', $plugin),
            config::DEFAULTS['retention'],
            $retention
        ));

        // Anti-spam.
        $settings->add(new admin_setting_heading(
            "{$plugin}/antispamheading",
            new lang_string('antispamheading', $plugin),
            new lang_string('antispamheading_desc', $plugin)
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/mintime",
            new lang_string('mintime', $plugin),
            new lang_string('mintime_desc', $plugin),
            config::DEFAULTS['mintime'],
            PARAM_INT,
            4
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/ratelimit",
            new lang_string('ratelimit', $plugin),
            new lang_string('ratelimit_desc', $plugin),
            config::DEFAULTS['ratelimit'],
            PARAM_INT,
            4
        ));
    }
    $ADMIN->add('localplugins', $settings);
}

$ADMIN->add('reports', new admin_externalpage(
    'local_slxdcontact_requests',
    new lang_string('requests', $plugin),
    new moodle_url('/local/slxdcontact/requests.php'),
    'local/slxdcontact:viewrequests'
));
