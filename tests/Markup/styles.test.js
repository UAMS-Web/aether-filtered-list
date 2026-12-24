// cspell:ignore jsdom nurs
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import axe from 'axe-core';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initAll, SEARCH_DELAY } from '../../resources/js/frontend/filtered-list.js';

/**
 * The three display styles under the block's script, in jsdom, over the pages
 * `tests/Integration/CardsStyleTest.php` renders in each style: a block with checkbox filters and a
 * block with dropdowns, each holding Medicine, Nursing and Pharmacy. The same steps run over each
 * style, so search and filters are shown to work the same in all three.
 */
const styles = ['cards', 'list', 'table'];

/**
 * Load a style's saved page into the test document, with stand-in open and close on each window.
 *
 * @param {string} style cards, list or table.
 */
function loadPage(style) {
    const page = readFileSync(resolve(import.meta.dirname, `../Fixtures/a11y/${style}.html`), 'utf8');
    const parsed = new DOMParser().parseFromString(page, 'text/html');
    document.documentElement.lang = parsed.documentElement.lang;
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
 * The names of a block's items, in page order: those shown, or every one.
 *
 * @param {HTMLElement} root The block.
 * @param {boolean} shownOnly Whether to leave out hidden items.
 * @returns {string[]} The names.
 */
function names(root, shownOnly = true) {
    const items = [...root.querySelectorAll(shownOnly ? '[data-fl-card]:not([hidden])' : '[data-fl-card]')];

    return items.map((item) => (item.querySelector('[data-fl-name]') ?? item.querySelector('th')).textContent.trim());
}

/**
 * Check a checkbox or choose an option, as a visitor does.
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
 * Click a table's sort button for a column.
 *
 * @param {number} column The column's position.
 */
function sortBy(column) {
    block(1).querySelector(`thead th[data-fl-sort="${column}"] button`).click();
}

/**
 * Each header's `aria-sort`, or null where it has none.
 *
 * @returns {(string|null)[]} The values, in column order.
 */
function sortStates() {
    return [...block(1).querySelectorAll('thead th')].map((header) => header.getAttribute('aria-sort'));
}

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    vi.useRealTimers();
});

describe.each(styles)('the %s style', (style) => {
    beforeEach(() => {
        loadPage(style);
        initAll();
    });

    it('searches, filters within and across groups, empties and resets as the cards do', () => {
        // Search for "nurs" and wait out the pause
        const search = block(1).querySelector('[data-fl-search]');
        search.value = 'nurs';
        search.dispatchEvent(new Event('input', { bubbles: true }));
        vi.advanceTimersByTime(SEARCH_DELAY);
        expect(names(block(1))).toEqual(['Nursing (BSN)']);
        expect(block(1).querySelector('[data-fl-status]').textContent).toBe('Showing 1 of 3 programs');

        // Clear it, then tick Online, then On campus too: one group widens the list
        search.value = '';
        search.dispatchEvent(new Event('input', { bubbles: true }));
        vi.advanceTimersByTime(SEARCH_DELAY);
        choose(block(1).querySelector('#filtered-list-1-f-format-1'), true);
        expect(names(block(1))).toEqual(['Nursing (BSN)']);
        choose(block(1).querySelector('#filtered-list-1-f-format-0'), true);
        expect(names(block(1))).toEqual(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)']);

        // Choose a college as well: the other group narrows it
        choose(block(1).querySelector('#filtered-list-1-group'), '2');
        expect(names(block(1))).toEqual(['Pharmacy (PharmD)']);

        // Choose Medicine with Online alone: nothing matches, and the empty message's button resets
        choose(block(1).querySelector('#filtered-list-1-f-format-0'), false);
        choose(block(1).querySelector('#filtered-list-1-group'), '0');
        expect(names(block(1))).toEqual([]);
        expect(block(1).querySelector('[data-fl-empty]').hidden).toBe(false);
        block(1).querySelector('[data-fl-reset]').click();
        vi.advanceTimersByTime(0);
        expect(names(block(1))).toEqual(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)']);
        expect(block(1).querySelector('[data-fl-status]').textContent).toBe('Showing all 3 programs');

        // The second block was never touched
        expect(names(block(2))).toEqual(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)']);
    });

    it('has no axe violations with the form shown', async () => {
        // axe waits on timers, which the fake ones would hold; jsdom draws nothing, so axe cannot
        // measure color contrast here, and the browser test does
        vi.useRealTimers();
        const results = await axe.run(document, { rules: { 'color-contrast': { enabled: false } } });

        expect(results.violations.flatMap((violation) => violation.nodes.map((node) => `${violation.id}: ${node.html}`))).toEqual([]);
    });
});

describe('the table', () => {
    beforeEach(() => {
        loadPage('table');
    });

    it('has plain text headers until the script puts a sort button in each', () => {
        // Expect text alone before, and a button holding the text and the icons after
        expect(block(1).querySelectorAll('thead button')).toHaveLength(0);
        initAll();
        const buttons = [...block(1).querySelectorAll('thead th > button.uamsweb-filtered-list__sort')];
        expect(buttons.map((button) => button.textContent.trim())).toEqual(['Program', 'College', 'Format', 'Length', 'Options']);
        expect(buttons.map((button) => button.type)).toEqual(['button', 'button', 'button', 'button', 'button']);
        expect(buttons[0].querySelectorAll('svg[aria-hidden="true"]')).toHaveLength(3);
        expect(sortStates()).toEqual([null, null, null, null, null]);
    });

    it('sorts by a column, A to Z first, then the other way, with aria-sort on that header alone', () => {
        // Sort by Program, then again, then by Options
        initAll();
        sortBy(0);
        expect(names(block(1), false)).toEqual(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)']);
        expect(sortStates()).toEqual(['ascending', null, null, null, null]);
        sortBy(0);
        expect(names(block(1), false)).toEqual(['Pharmacy (PharmD)', 'Nursing (BSN)', 'Medicine (MD)']);
        expect(sortStates()).toEqual(['descending', null, null, null, null]);
        sortBy(4);

        // Expect the empty Options cell first, then the others, and Program's state gone
        expect(names(block(1), false)).toEqual(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)']);
        expect(sortStates()).toEqual([null, null, null, null, 'ascending']);
        sortBy(4);
        expect(names(block(1), false)).toEqual(['Pharmacy (PharmD)', 'Nursing (BSN)', 'Medicine (MD)']);
    });

    it('keeps the rows the filters hid hidden as it sorts, and keeps focus on the button', () => {
        // Filter to Nursing and Pharmacy, then sort by Program descending from the keyboard's button
        initAll();
        choose(block(1).querySelector('#filtered-list-1-f-format-1'), true);
        const button = block(1).querySelector('thead th[data-fl-sort="0"] button');
        button.focus();
        sortBy(0);
        sortBy(0);

        // Expect the hidden rows still hidden, in their sorted places, and focus where it was
        expect(names(block(1), false)).toEqual(['Pharmacy (PharmD)', 'Nursing (BSN)', 'Medicine (MD)']);
        expect(names(block(1))).toEqual(['Nursing (BSN)']);
        expect(document.activeElement).toBe(button);
    });

    it('sorts each table on its own', () => {
        // Sort the first block descending
        initAll();
        sortBy(0);
        sortBy(0);

        // Expect the second block's rows and headers untouched
        expect(names(block(2), false)).toEqual(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)']);
        expect([...block(2).querySelectorAll('thead th')].map((header) => header.getAttribute('aria-sort'))).toEqual([null, null, null, null, null]);
    });
});
