# Contact form (local_slxdcontact)

[Castellano](README.es.md)

Moodle local plugin with a public contact page where anyone, logged in or not, can ask for information about a course
or in general. Each request is stored in the site, sent in full to the team by email (replying answers the person) and
acknowledged to the person.

## Requirements

- Moodle 4.5 to 5.3.
- Optional: [local_slxdcatalogue](https://github.com/studiolxd/moodle-local_slxdcatalogue), for the course menu and the
  course links, and local_slxdbotguard, for Cloudflare Turnstile and its other checks. Neither is required and this
  plugin does not depend on them.

## Installation

Copy the plugin to `local/slxdcontact` and visit Site administration > Notifications.

## The page

The form is at `/local/slxdcontact/index.php`. Two optional parameters:

| Parameter   | What it does                                                                     |
|-------------|----------------------------------------------------------------------------------|
| `courseid`  | Preselects a course in the menu.                                                 |
| `returnurl` | Page of the site the person came from (otherwise the referer is used). It is stored with the request and the "Continue" button goes back to it. |

To connect it with the catalogue, set the request information address of local_slxdcatalogue to
`/local/slxdcontact/index.php?courseid={courseid}`.

Logged in users do not type their name and email: those of their account are used.

The form is sent without leaving the page: errors appear next to each field and the confirmation takes the place of
the form. Without JavaScript it is posted as a normal form.

## Embedding the form in another page

Any page of the site (a landing page, a theme layout, another plugin) can show the same form:

```php
echo \local_slxdcontact\api::render_form([
    'courseid' => 0,     // Course to preselect; leave it out to take ?courseid= from the page address.
    'returnurl' => '',   // Local address of the page; '' is the current page.
    'id' => 'contact',   // Id of the element that wraps the form, the anchor to link to it.
    'intro' => false,    // Whether to show the introduction set in the plugin.
]);
```

Every option is optional. Call it before the page footer is printed: the form adds its JavaScript to the page.
It is the same form as the contact page, with the same settings and anti-spam, and it is sent the same way: without
leaving the page or, without JavaScript, to the contact page, whose "Continue" button goes back to the page that
embeds it. The page is stored with the request. One form per page.

To choose a course from the same page:

- an address with the parameter, such as `/my/landing.php?courseid=17#contact`;
- or a link with the attribute `data-local-slxdcontact-courseid`, which chooses the course and takes the person to
  the form without reloading the page:

  ```html
  <a href="#contact" data-local-slxdcontact-courseid="17">Request information</a>
  ```

The wrapper has `scroll-margin-top: 5rem`, so that a fixed navigation bar does not cover the start of the form; a
theme can change it.

## Settings

Site administration > Plugins > Local plugins > Contact form.

- **Recipients**: addresses that receive the requests, separated by commas. When empty, the support contact of the site.
- **Introduction**: text above the form.
- **Fields**: name, email and the privacy consent are always there. Phone, company and message can be hidden, optional
  or required. The course menu lists the published catalogue entries, or the visible courses without the catalogue.
- **Privacy policy**: address linked from the consent; when empty, the site policy, if there is one.
- **Marketing consent**: an optional unticked checkbox, stored with the request and sent in the event.
- **Acknowledge requests**, **Store requests** and **Keep requests for** (a scheduled task deletes older ones;
  12 months by default).
- **Anti-spam**: minimum time and requests per hour (per hashed IP address, session and user; no IP addresses are
  stored).

## Requests

Site administration > Reports > Contact requests: list with filters (status, course, text), details, status (pending or
handled), deletion and download in any data format of the site (CSV, Excel, ODS…).

| Capability                          | Default | Allows                         |
|-------------------------------------|---------|--------------------------------|
| `local/slxdcontact:viewrequests`    | Manager | See and download the requests. |
| `local/slxdcontact:managerequests`  | Manager | Change and delete them.        |

## Anti-spam

The form has its own honeypot field, minimum filling time and rate limit. When local_slxdbotguard is installed, the
form registers itself through the hook `\local_slxdbotguard\hook\register_forms` and gets its checks (Cloudflare
Turnstile among them), which are turned on or off in the settings of local_slxdbotguard.

## For other plugins

Every request triggers `\local_slxdcontact\event\request_created`, with `requestid`, `courseid` and
`marketingconsent` in `other` and the user, if logged in, as related user. A CRM or marketing plugin can observe it,
for example to add the person to a list when they agreed to it.

## Templates

Every piece of HTML is a Mustache template that a theme can override in `templates/local_slxdcontact/`:

| Template             | What it draws                                  |
|----------------------|------------------------------------------------|
| `form`               | The form, on the page or embedded: introduction, error and form (keep its `data-region` attributes). |
| `confirmation`       | The message after sending.                     |
| `honeypot`           | The trap field for bots.                       |
| `email_team`         | Email to the team.                             |
| `email_confirmation` | Acknowledgement to the person.                 |
| `request`            | Details of a request.                          |
| `requests_filters`   | Filters of the list of requests.               |

## Privacy

The plugin implements the Privacy API: a request belongs to a user when it was sent logged in or with the email
address of the account, and it is exported and deleted with the rest of their data.

## Development

```bash
vendor/bin/phpunit --testsuite local_slxdcontact_testsuite
```

## Licence

GNU GPL v3 or later. © 2026 Studio LXD.
