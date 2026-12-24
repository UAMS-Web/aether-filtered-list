// cspell:ignore jsdom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import axe from 'axe-core';
import { beforeEach, describe, expect, it } from 'vitest';

/**
 * The Filtered List block's cards style, checked with axe.
 *
 * The page is the one `tests/Integration/CardsStyleTest.php` renders and keeps current: a block
 * with checkbox filters and a block with dropdowns. It is checked as served, with no script, and
 * as the block's script will leave it, with the filter form and the details buttons shown, the
 * inline details hidden and a details window open.
 */
const page = readFileSync(resolve(import.meta.dirname, '../Fixtures/a11y/cards.html'), 'utf8');

/**
 * Load the saved page into the test document.
 */
function loadPage() {
    const parsed = new DOMParser().parseFromString(page, 'text/html');
    document.documentElement.lang = parsed.documentElement.lang;
    document.head.innerHTML = parsed.head.innerHTML;
    document.body.innerHTML = parsed.body.innerHTML;
}

/**
 * Change the page as the block's script will: show the form and the details buttons, hide the
 * inline details and open the first details window.
 */
function enhance() {
    for (const element of document.querySelectorAll('[data-fl-filters], [data-fl-open]')) {
        element.hidden = false;
    }

    for (const element of document.querySelectorAll('[data-fl-details]')) {
        element.hidden = true;
    }

    document.querySelector('[data-fl-dialog]').setAttribute('open', '');
}

/**
 * Run axe over the whole document.
 *
 * @returns {Promise<axe.AxeResults>} The results.
 */
function check() {
    // jsdom draws nothing, so axe cannot measure color contrast here
    return axe.run(document, { rules: { 'color-contrast': { enabled: false } } });
}

/**
 * The violations, as rule ids with the markup each one names.
 *
 * @param {axe.AxeResults} results The results.
 * @returns {string[]} One line per element in violation.
 */
function violations(results) {
    return results.violations.flatMap((violation) => violation.nodes.map((node) => `${violation.id}: ${node.html}`));
}

describe('the cards style', () => {
    beforeEach(() => {
        loadPage();
    });

    it('loads both blocks, with the form, cards and details windows', () => {
        // Expect the page to hold what the check is meant to see
        expect(document.querySelectorAll('[data-filtered-list]')).toHaveLength(2);
        expect(document.querySelectorAll('[data-fl-filters] select').length).toBeGreaterThan(0);
        expect(document.querySelectorAll('[data-fl-filters] input[type="checkbox"]').length).toBeGreaterThan(0);
        expect(document.querySelectorAll('[data-fl-card]').length).toBeGreaterThan(0);
        expect(document.querySelectorAll('[data-fl-dialog]').length).toBeGreaterThan(0);
    });

    it('has no violations as served, with no script', async () => {
        // Check the page as it arrives
        const results = await check();

        // Expect no violations, from a run that checked something
        expect(violations(results)).toEqual([]);
        expect(results.passes.length).toBeGreaterThan(0);
    });

    it('has no violations with the form and details buttons shown and a details window open', async () => {
        // Change the page as the script will, then check it
        enhance();
        const results = await check();

        // Expect the form's controls to have been checked, and no violations
        expect(violations(results)).toEqual([]);
        expect(results.passes.map((pass) => pass.id)).toContain('label');
    });

    it('reports a violation when a control loses its label', async () => {
        // Show the form and take the search box's label away
        enhance();
        document.querySelector('label[for$="-search"]').remove();
        const results = await check();

        // Expect the missing label to be reported, so a clean result above means something
        expect(results.violations.map((violation) => violation.id)).toContain('label');
    });
});
