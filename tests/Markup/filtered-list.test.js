import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initAll, SEARCH_DELAY } from '../../resources/js/frontend/filtered-list.js';

/**
 * The Filtered List block's script, run in jsdom over the page `tests/Integration/CardsStyleTest.php`
 * renders: a block with checkbox filters and a block with dropdowns, each holding Medicine,
 * Nursing and Pharmacy. jsdom has no modal dialogs, so the details window's focus trap and
 * Escape are checked in a browser by `tests/Browser/cards.spec.js`; here the window's open and
 * close are stand-ins that record the change.
 */
const page = readFileSync(resolve(import.meta.dirname, '../Fixtures/a11y/cards.html'), 'utf8');

/**
 * Load the saved page into the test document, with stand-in open and close on each window.
 */
function loadPage() {
    const parsed = new DOMParser().parseFromString(page, 'text/html');
    document.head.innerHTML = parsed.head.innerHTML;
    document.body.innerHTML = parsed.body.innerHTML;

    for (const dialog of document.querySelectorAll('[data-fl-dialog]')) {
        dialog.showModal = function showModal() {
            this.setAttribute('open', '');
        };
        dialog.close = function close() {
            this.removeAttribute('open');
            this.dispatchEvent(new Event('close'));
        };
    }
}

/**
 * The block with the given number on the page.
 *
 * @param {number} number 1 or 2.
 * @returns {HTMLElement} The block.
 */
function block(number) {
    return document.getElementById(`filtered-list-${number}`);
}

/**
 * The names of a block's cards that are shown.
 *
 * @param {HTMLElement} root The block.
 * @returns {string[]} The names.
 */
function shownNames(root) {
    return [...root.querySelectorAll('[data-fl-card]:not([hidden]) [data-fl-name]')].map((name) => name.textContent.trim());
}

/**
 * The block's status line.
 *
 * @param {HTMLElement} root The block.
 * @returns {string} The text.
 */
function status(root) {
    return root.querySelector('[data-fl-status]').textContent;
}

/**
 * Check or clear a checkbox, or choose an option, as a visitor does.
 *
 * @param {HTMLInputElement|HTMLSelectElement} control The control.
 * @param {boolean|string} value Checked, or the option's value.
 */
function choose(control, value) {
    if (control instanceof HTMLSelectElement) {
        control.value = value;
    } else {
        control.checked = value;
    }

    control.dispatchEvent(new Event('change', { bubbles: true }));
}

/**
 * Type into a block's search box.
 *
 * @param {HTMLElement} root The block.
 * @param {string} text The text.
 * @returns {HTMLInputElement} The search box.
 */
function type(root, text) {
    const search = root.querySelector('[data-fl-search]');
    search.focus();
    search.value = text;
    search.dispatchEvent(new Event('input', { bubbles: true }));

    return search;
}

const all = ['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)'];

beforeEach(() => {
    vi.useFakeTimers();
    loadPage();
});

afterEach(() => {
    vi.useRealTimers();
});

describe('without the script', () => {
    it('shows every card, description and link, and no form or buttons', () => {
        // Expect the page as served to be complete on its own
        expect(shownNames(block(1))).toEqual(all);
        expect(block(1).querySelector('[data-fl-filters]').hidden).toBe(true);
        expect([...block(1).querySelectorAll('[data-fl-details]')].every((details) => !details.hidden)).toBe(true);
        expect(block(1).querySelectorAll('[data-fl-details] a[href]')).toHaveLength(2);
        expect([...block(1).querySelectorAll('[data-fl-open]')].every((button) => button.hidden)).toBe(true);
    });
});

describe('the script', () => {
    beforeEach(() => {
        initAll();
    });

    it('shows the form, and swaps each card’s inline details for its name button', () => {
        // Expect the form and the buttons shown, and the inline details and plain names hidden
        const nursing = block(1).querySelectorAll('[data-fl-card]')[1];
        expect(block(1).querySelector('[data-fl-filters]').hidden).toBe(false);
        expect(nursing.querySelector('[data-fl-open]').hidden).toBe(false);
        expect(nursing.querySelector('[data-fl-name]').hidden).toBe(true);
        expect(nursing.querySelector('[data-fl-details]').hidden).toBe(true);
        expect(status(block(1))).toBe('3 programs');
    });

    it('leaves a card with no details as plain text', () => {
        // Expect Medicine, which has no description or link, to keep its name and gain no button
        const medicine = block(1).querySelectorAll('[data-fl-card]')[0];
        expect(medicine.querySelector('[data-fl-open]')).toBeNull();
        expect(medicine.querySelector('[data-fl-name]').hidden).toBe(false);
    });

    it('searches half a second after the last key, without moving focus', () => {
        // Type, and expect nothing to change before the pause ends
        const search = type(block(1), '  NURSING ');
        vi.advanceTimersByTime(SEARCH_DELAY - 1);
        expect(shownNames(block(1))).toEqual(all);

        // Expect the match once it does, the count announced and focus still in the box
        vi.advanceTimersByTime(1);
        expect(shownNames(block(1))).toEqual(['Nursing (BSN)']);
        expect(status(block(1))).toBe('Showing 1 of 3 programs');
        expect(document.activeElement).toBe(search);
    });

    it('waits for the last key when keys follow each other', () => {
        // Type twice within the pause
        type(block(1), 'pharm');
        vi.advanceTimersByTime(SEARCH_DELAY - 100);
        type(block(1), 'nurs');
        vi.advanceTimersByTime(SEARCH_DELAY - 1);

        // Expect no search yet, then only the second
        expect(shownNames(block(1))).toEqual(all);
        vi.advanceTimersByTime(1);
        expect(shownNames(block(1))).toEqual(['Nursing (BSN)']);
    });

    it('searches at once when the form is submitted', () => {
        // Type and press Enter
        type(block(1), 'medicine');
        block(1).querySelector('[data-fl-filters]').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

        // Expect the match with no wait
        expect(shownNames(block(1))).toEqual(['Medicine (MD)']);
    });

    it('widens the list with each box ticked in one group, and narrows it across groups', () => {
        // Tick Online, then On campus too, in the Format group
        const online = block(1).querySelector('#filtered-list-1-f-format-1');
        const onCampus = block(1).querySelector('#filtered-list-1-f-format-0');
        online.focus();
        choose(online, true);
        expect(shownNames(block(1))).toEqual(['Nursing (BSN)']);
        choose(onCampus, true);
        expect(shownNames(block(1))).toEqual(all);

        // Choose a college as well, and expect only that college's programs, with focus unmoved
        choose(block(1).querySelector('#filtered-list-1-group'), '2');
        expect(shownNames(block(1))).toEqual(['Pharmacy (PharmD)']);
        expect(status(block(1))).toBe('Showing 1 of 3 programs');
        expect(document.activeElement).toBe(online);
    });

    it('takes hidden cards out of the tab order', () => {
        // Filter to one college
        choose(block(1).querySelector('#filtered-list-1-group'), '0');

        // Expect the other cards hidden, and so their buttons unreachable
        const hidden = [...block(1).querySelectorAll('[data-fl-card]')].filter((card) => card.hidden);
        expect(hidden).toHaveLength(2);
        expect(hidden.every((card) => card.hasAttribute('hidden'))).toBe(true);
    });

    it('shows the empty message when nothing matches, and its button resets the filters', () => {
        // Choose filters no program has together
        choose(block(1).querySelector('#filtered-list-1-f-format-1'), true);
        choose(block(1).querySelector('#filtered-list-1-group'), '0');
        expect(shownNames(block(1))).toEqual([]);
        expect(status(block(1))).toBe('Showing 0 of 3 programs');
        expect(block(1).querySelector('[data-fl-empty]').hidden).toBe(false);

        // Press Reset filters in the message, and expect every card back and focus in the search box
        block(1).querySelector('[data-fl-reset]').click();
        vi.runAllTimers();
        expect(shownNames(block(1))).toEqual(all);
        expect(status(block(1))).toBe('Showing all 3 programs');
        expect(block(1).querySelector('[data-fl-empty]').hidden).toBe(true);
        expect(document.activeElement).toBe(block(1).querySelector('[data-fl-search]'));
    });

    it('filters again after the form’s own Reset button', () => {
        // Filter, then reset the form
        choose(block(1).querySelector('#filtered-list-1-group'), '1');
        block(1).querySelector('[data-fl-filters]').reset();
        vi.runAllTimers();

        // Expect every card
        expect(shownNames(block(1))).toEqual(all);
    });

    it('filters each block on its own', () => {
        // Filter the first block only
        choose(block(1).querySelector('#filtered-list-1-group'), '0');
        type(block(2), 'pharmacy');
        vi.runAllTimers();

        // Expect each block to show its own result
        expect(shownNames(block(1))).toEqual(['Medicine (MD)']);
        expect(shownNames(block(2))).toEqual(['Pharmacy (PharmD)']);
        expect(status(block(2))).toBe('Showing 1 of 3 programs');

        // And a dropdown filter in the second block to leave the first alone
        choose(block(2).querySelector('#filtered-list-2-f-format'), '1');
        expect(shownNames(block(2))).toEqual([]);
        expect(shownNames(block(1))).toEqual(['Medicine (MD)']);
    });

    it('opens a card’s window with focus on its title, and returns focus to the button on close', () => {
        // Open Nursing's window
        const nursing = block(1).querySelectorAll('[data-fl-card]')[1];
        const opener = nursing.querySelector('[data-fl-open]');
        const dialog = nursing.querySelector('[data-fl-dialog]');
        opener.focus();
        opener.click();

        // Expect it open, with focus on its title
        expect(dialog.hasAttribute('open')).toBe(true);
        expect(document.activeElement).toBe(dialog.querySelector('h2'));
        expect(dialog.querySelector('h2').getAttribute('tabindex')).toBe('-1');

        // Close it, and expect focus back on the button
        dialog.querySelector('[data-fl-close]').click();
        expect(dialog.hasAttribute('open')).toBe(false);
        expect(document.activeElement).toBe(opener);
    });

    it('closes the window on a click on its backdrop but not on its content', () => {
        // Open Pharmacy's window, then click inside it and on it
        const pharmacy = block(1).querySelectorAll('[data-fl-card]')[2];
        const dialog = pharmacy.querySelector('[data-fl-dialog]');
        pharmacy.querySelector('[data-fl-open]').click();
        dialog.querySelector('h2').click();
        expect(dialog.hasAttribute('open')).toBe(true);
        dialog.click();

        // Expect only the click on the backdrop to close it
        expect(dialog.hasAttribute('open')).toBe(false);
    });

    it('turns each block on once, however often it runs', () => {
        // Run again, then filter
        initAll();
        choose(block(1).querySelector('#filtered-list-1-group'), '1');

        // Expect one result and every block marked
        expect(shownNames(block(1))).toEqual(['Nursing (BSN)']);
        expect(document.querySelectorAll('[data-filtered-list][data-fl-ready]')).toHaveLength(2);
    });
});

// cspell:ignore nurs
