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
 * English strings of local_slxdcontact.
 *
 * @package    local_slxdcontact
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['antispamheading'] = 'Anti-spam';
$string['antispamheading_desc'] = 'The form always has a hidden trap field for bots. When local_slxdbotguard is installed, its checks (Cloudflare Turnstile among them) can be enabled for this form in its settings.';
$string['botguardform'] = 'Contact form';
$string['botguardform_desc'] = 'Contact and information request page (local/slxdcontact/index.php).';
$string['confirmation'] = 'Thank you. We have received your request and will answer at <strong>{$a}</strong>.';
$string['course'] = 'Course';
$string['dataheading'] = 'Emails and stored requests';
$string['deleteconfirm'] = 'Delete the request of {$a}? It cannot be undone.';
$string['email'] = 'Email';
$string['emailconfirmation_body'] = 'We have received your request and will answer as soon as possible.';
$string['emailconfirmation_bodycourse'] = 'We have received your request about {$a->course} and will answer as soon as possible.';
$string['emailconfirmation_courselink'] = 'See the course';
$string['emailconfirmation_greeting'] = 'Hello {$a->name},';
$string['emailconfirmation_message'] = 'Your message:';
$string['emailconfirmation_signature'] = 'The {$a->site} team';
$string['emailconfirmation_subject'] = 'We have received your request';
$string['emailteam_intro'] = 'New contact request.';
$string['emailteam_introcourse'] = 'New information request about the course {$a}.';
$string['emailteam_reply'] = 'Reply to this email to answer {$a}.';
$string['emailteam_subject'] = 'Contact request from {$a}';
$string['emailteam_subjectcourse'] = 'Information request: {$a}';
$string['error_connection'] = 'Your request could not be sent: there was no answer from the site. Please check your connection and try again.';
$string['error_notsent'] = 'Your request could not be sent. Please try again later.';
$string['error_ratelimit'] = 'You have sent several requests in a short time. Please try again later.';
$string['error_session'] = 'Your session has expired. Please reload the page and send the form again.';
$string['error_spam'] = 'Your request could not be sent.';
$string['error_toofast'] = 'The form was sent too quickly. Please check it and send it again.';
$string['event_requestcreated'] = 'Contact request sent';
$string['fieldhidden'] = 'Hidden';
$string['fieldoptional'] = 'Optional';
$string['fieldrequired'] = 'Required';
$string['fieldsheading'] = 'Fields';
$string['fieldsheading_desc'] = 'Name, email and the privacy consent are always in the form. The other fields can be hidden, optional or required.';
$string['generalrequest'] = 'General request';
$string['honeypot'] = 'Leave this field empty';
$string['intro'] = 'Introduction';
$string['intro_desc'] = 'Text shown above the form.';
$string['invalidemail_field'] = 'Check your email address: it does not look valid.';
$string['marketingconsent'] = 'I would like to receive news and offers by email.';
$string['marketingconsent_setting'] = 'Ask for marketing consent';
$string['marketingconsent_setting_desc'] = 'Adds an optional checkbox, unticked, to agree to receive marketing communications. The answer is stored with the request and sent in the event, for other plugins.';
$string['marketingconsent_short'] = 'Marketing consent';
$string['markhandled'] = 'Mark as handled';
$string['markpending'] = 'Mark as pending';
$string['message'] = 'Message';
$string['mintime'] = 'Minimum time';
$string['mintime_desc'] = 'Seconds that must pass between showing the form and sending it, for visitors without a session (0 for no check).';
$string['name'] = 'Name';
$string['organisation'] = 'Company or organisation';
$string['pageheading'] = 'Contact page';
$string['pageheading_desc'] = 'The page is at <a href="{$a}">{$a}</a>. Add <code>?courseid=</code> to preselect a course, for example in the request information address of local_slxdcatalogue: <code>/local/slxdcontact/index.php?courseid={courseid}</code>.';
$string['pagetitle'] = 'Contact';
$string['pageurl'] = 'Sent from';
$string['phone'] = 'Phone';
$string['pluginname'] = 'Contact form';
$string['privacy:metadata:email'] = 'The request is sent by email to the recipients set in the plugin, and an acknowledgement to the person who sent it.';
$string['privacy:metadata:email:email'] = 'Email address of the person.';
$string['privacy:metadata:email:message'] = 'Message of the request.';
$string['privacy:metadata:email:name'] = 'Name of the person.';
$string['privacy:metadata:email:organisation'] = 'Company or organisation of the person.';
$string['privacy:metadata:email:phone'] = 'Phone of the person.';
$string['privacy:metadata:request'] = 'Contact and information requests sent with the form.';
$string['privacy:metadata:request:courseid'] = 'Course the request is about.';
$string['privacy:metadata:request:email'] = 'Email address of the person.';
$string['privacy:metadata:request:marketingconsent'] = 'Whether the person agreed to receive marketing communications.';
$string['privacy:metadata:request:message'] = 'Message of the request.';
$string['privacy:metadata:request:name'] = 'Name of the person.';
$string['privacy:metadata:request:organisation'] = 'Company or organisation of the person.';
$string['privacy:metadata:request:pageurl'] = 'Page of the site the request was sent from.';
$string['privacy:metadata:request:phone'] = 'Phone of the person.';
$string['privacy:metadata:request:timecreated'] = 'When the request was sent.';
$string['privacy:metadata:request:userid'] = 'User who sent the request, when logged in.';
$string['privacyconsent'] = 'I accept the privacy policy.';
$string['privacyconsent_link'] = 'I accept the <a href="{$a}" target="_blank">privacy policy</a>.';
$string['privacyconsent_required'] = 'You must accept the privacy policy.';
$string['privacyurl'] = 'Privacy policy';
$string['privacyurl_desc'] = 'Address of the privacy policy linked from the consent. It can start with / for an address of this site. When empty, the site policy is used, if there is one.';
$string['ratelimit'] = 'Requests per hour';
$string['ratelimit_desc'] = 'Requests allowed per hour from the same IP address, session or user (0 for no limit).';
$string['recipients'] = 'Recipients';
$string['recipients_desc'] = 'Email addresses that receive the requests, separated by commas. When empty, the support contact of the site is used.';
$string['reply'] = 'Reply by email';
$string['replysubject'] = 'Re: {$a}';
$string['requestdeleted'] = 'Request deleted.';
$string['requests'] = 'Contact requests';
$string['required_email'] = 'Type your email address.';
$string['required_message'] = 'Tell us what you would like to know.';
$string['required_name'] = 'Type your name.';
$string['required_organisation'] = 'Type the name of your company or organisation.';
$string['required_phone'] = 'Type your phone number.';
$string['retention'] = 'Keep requests for';
$string['retention_desc'] = 'Older requests are deleted by a scheduled task.';
$string['retentionforever'] = 'Forever';
$string['searchplaceholder'] = 'Name, email, phone…';
$string['send'] = 'Send';
$string['sendconfirmation'] = 'Acknowledge requests';
$string['sendconfirmation_desc'] = 'Sends the person an email that confirms the request was received, with a copy of the message.';
$string['showcourses'] = 'Course menu';
$string['showcourses_desc'] = 'Lets the person choose the course the request is about: the published entries of local_slxdcatalogue when it is installed, or the visible courses.';
$string['slxdcontact:managerequests'] = 'Change and delete contact requests';
$string['slxdcontact:viewrequests'] = 'View contact requests';
$string['status'] = 'Status';
$string['statushandled'] = 'Handled';
$string['statuspending'] = 'Pending';
$string['storerequests'] = 'Store requests';
$string['storerequests_desc'] = 'Keeps the requests in the site, in Site administration > Reports > Contact requests. When off, they are only sent by email.';
$string['task_cleanup'] = 'Delete old contact requests';
$string['viewrequests'] = 'View the requests';
