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
 * Sends the contact form without leaving the page, and lets links of the page choose its course.
 *
 * The form posts to the contact page; with this module it is sent to ajax.php instead. Errors go next to each field
 * (through the same event as Moodle's own form validation) and the confirmation takes the place of the form. Links
 * with a data-local-slxdcontact-courseid attribute choose that course in the menu and take the person to the form.
 *
 * @module     local_slxdcontact/form
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {unWatchForm} from 'core_form/changechecker';
import {notifyFieldValidationFailure} from 'core_form/events';

const SELECTORS = {
    ERROR: '[data-region="local_slxdcontact-error"]',
    CONFIRMATION: '[data-region="local_slxdcontact-confirmation"]',
    COURSE_LINK: '[data-local-slxdcontact-courseid]',
    COURSE_MENU: 'select[name="courseid"]',
    FIRST_FIELD: 'input:not([type="hidden"]):not([tabindex="-1"]):not([disabled]), select, textarea',
    TURNSTILE: '.local-slxdbotguard-turnstile',
};

/** @var {string[]} Fields that show an error of the last submission. */
let invalidFields = [];

/**
 * Whether the person prefers less motion.
 *
 * @returns {boolean}
 */
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Brings an element into view.
 *
 * @param {HTMLElement} element
 */
const scrollTo = (element) => element.scrollIntoView({behavior: reducedMotion() ? 'auto' : 'smooth', block: 'start'});

/**
 * Shows or clears the error of the whole form.
 *
 * @param {HTMLElement} wrapper
 * @param {string} message Empty to clear it.
 */
const showError = (wrapper, message) => {
    const alert = wrapper.querySelector(SELECTORS.ERROR);
    if (!alert) {
        return;
    }
    alert.textContent = message;
    alert.hidden = message === '';
    if (message !== '') {
        scrollTo(alert);
    }
};

/**
 * Shows or clears the error of a field.
 *
 * @param {HTMLFormElement} form
 * @param {string} name Name of the field.
 * @param {string} message Empty to clear it.
 * @returns {boolean} Whether the field has a place for the error.
 */
const showFieldError = (form, name, message) => {
    const field = form.querySelector('#' + CSS.escape('id_' + name));
    // Boost and the themes based on it show the error and mark the field; the event is then cancelled.
    if (field && notifyFieldValidationFailure(field, message).defaultPrevented) {
        return true;
    }
    // Other themes, and items without a field (the bot check of local_slxdbotguard): the feedback of the item.
    const feedback = form.querySelector('#' + CSS.escape('id_error_' + name));
    if (!feedback) {
        return false;
    }
    feedback.textContent = message;
    feedback.style.display = message === '' ? '' : 'block';
    return true;
};

/**
 * Asks Cloudflare Turnstile (local_slxdbotguard) for a new token: each one is checked only once.
 *
 * @param {HTMLFormElement} form
 */
const resetTurnstile = (form) => {
    const container = form.querySelector(SELECTORS.TURNSTILE);
    if (container && window.turnstile) {
        window.turnstile.reset(container);
    }
};

/**
 * Sends the form and shows the answer.
 *
 * @param {HTMLElement} wrapper
 * @param {HTMLFormElement} form
 * @param {object} config
 */
const send = async(wrapper, form, config) => {
    const buttons = form.querySelectorAll('[type="submit"]');
    const data = new FormData(form);
    if (config.standalone) {
        data.append('local_slxdcontact_standalone', '1');
    }
    buttons.forEach((button) => {
        button.disabled = true;
    });
    wrapper.setAttribute('aria-busy', 'true');
    showError(wrapper, '');
    invalidFields.forEach((name) => showFieldError(form, name, ''));
    invalidFields = [];

    let response;
    try {
        const answer = await fetch(config.url, {method: 'POST', body: data, credentials: 'same-origin'});
        response = await answer.json();
    } catch (error) {
        response = null;
    }
    buttons.forEach((button) => {
        button.disabled = false;
    });
    wrapper.removeAttribute('aria-busy');

    if (response && response.status === 'sent') {
        // The form goes away: the warning about leaving with unsaved changes no longer applies to it.
        unWatchForm(form);
        wrapper.innerHTML = response.html;
        const confirmation = wrapper.querySelector(SELECTORS.CONFIRMATION) || wrapper;
        scrollTo(confirmation);
        confirmation.focus({preventScroll: true});
        return;
    }

    // Moodle took the submit event as the form being saved: it is not, so leaving the page warns again.
    delete form.dataset.formSubmitted;
    resetTurnstile(form);
    if (response && response.status === 'invalid') {
        invalidFields = Object.keys(response.errors);
        const unplaced = invalidFields.filter((name) => !showFieldError(form, name, response.errors[name]));
        if (unplaced.length) {
            showError(wrapper, unplaced.map((name) => response.errors[name]).join(' '));
        }
        return;
    }
    showError(wrapper, (response && response.status === 'rejected' && response.message) || config.connectionError);
};

/**
 * Chooses a course in the menu, when it is there, and takes the person to the form.
 *
 * @param {HTMLElement} wrapper
 * @param {string} courseid
 */
const chooseCourse = (wrapper, courseid) => {
    const menu = wrapper.querySelector(SELECTORS.COURSE_MENU);
    // No change event: choosing the course from a link is not something the person typed, so leaving the page
    // does not warn about it.
    if (menu && Array.from(menu.options).some((option) => option.value === courseid)) {
        menu.value = courseid;
    }
    scrollTo(wrapper);
    const first = wrapper.querySelector(SELECTORS.FIRST_FIELD) || wrapper;
    first.focus({preventScroll: true});
};

/**
 * Sets up a form.
 *
 * @param {string} id Id of the element that wraps the form.
 * @param {string} url Address of ajax.php.
 * @param {boolean} standalone Whether it is the contact page.
 * @param {string} connectionError Message when there is no answer.
 */
export const init = (id, url, standalone, connectionError) => {
    const wrapper = document.getElementById(id);
    const form = wrapper ? wrapper.querySelector('form') : null;
    if (!form) {
        return;
    }
    const config = {url, standalone, connectionError};

    // Listened to on the document, so that it runs after Moodle's own validation, which cancels the event when a
    // required field is empty.
    document.addEventListener('submit', (event) => {
        if (event.target !== form || event.defaultPrevented) {
            return;
        }
        event.preventDefault();
        send(wrapper, form, config);
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest(SELECTORS.COURSE_LINK);
        if (!link) {
            return;
        }
        event.preventDefault();
        chooseCourse(wrapper, link.dataset.localSlxdcontactCourseid);
    });
};
