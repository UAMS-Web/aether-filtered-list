/**
 * The Filtered List block's script: search, filters, details windows and the table's sort for
 * every block on the page, each block on its own.
 *
 * The block's markup works without it: every item shows, with its description and page link, and
 * the filter form stays hidden. This script shows the form, filters the items (cards, list rows or
 * table rows, all carrying `data-fl-card`) by their `data-search` and `data-fl-g-<group>`
 * attributes, announces the count in the block's status line, turns each name with details into a
 * button that opens its details window, and puts a sort button in each of a table's column
 * headers. Hidden items carry `hidden`, so they leave the tab order, and filtering never moves
 * focus.
 */
import '../../css/frontend/filtered-list.css';
import { normalizeQuery, sortOrder, statusText, visibility } from './filter.js';

/**
 * How long the search waits after the last key before it filters, in milliseconds.
 */
export const SEARCH_DELAY = 500;

/**
 * The elements in a details window a keyboard can reach.
 */
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Turn on every block in a document that is not on yet.
 *
 * @param {Document} root The document.
 */
export function initAll(root = document) {
    for (const block of root.querySelectorAll('[data-filtered-list]:not([data-fl-ready])')) {
        init(block);
    }
}

/**
 * Turn on one block: its details windows, then its search and filters, then a table's sort.
 *
 * @param {HTMLElement} block The block's `[data-filtered-list]` element.
 */
export function init(block) {
    block.setAttribute('data-fl-ready', '');

    for (const card of block.querySelectorAll('[data-fl-card]')) {
        initDetails(card);
    }

    initFilters(block);

    const table = block.querySelector('[data-fl-table]');

    if (table) {
        initSort(table);
    }
}

/**
 * The sort icons: both arrows while a column is unsorted, then the arrow for its order. The
 * stylesheet shows one at a time from the header's `aria-sort`, which is what a screen reader
 * announces; the icons only show it.
 */
const SORT_ICONS = [
    ['none', 'M8 9l4-4 4 4M16 15l-4 4-4-4'],
    ['ascending', 'M8 14l4-4 4 4'],
    ['descending', 'M16 10l-4 4-4-4'],
];

/**
 * Put a sort button in each of the table's column headers. A click sorts the rows by that column,
 * A to Z first and then the other way, and sets `aria-sort` on its header alone. Without the script
 * the headers stay plain text.
 *
 * @param {HTMLTableElement} table The table.
 */
function initSort(table) {
    // cspell:ignore uamsweb
    const body = table.tBodies[0];
    const headers = [...table.querySelectorAll('thead [data-fl-sort]')];

    for (const header of headers) {
        const column = Number.parseInt(header.dataset.flSort ?? '', 10);
        const button = table.ownerDocument.createElement('button');
        button.type = 'button';
        button.className = 'uamsweb-filtered-list__sort';
        button.append(...header.childNodes);

        for (const [name, path] of SORT_ICONS) {
            button.insertAdjacentHTML('beforeend', `<svg class="uamsweb-filtered-list__sort-icon uamsweb-filtered-list__sort-icon--${name}" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${path}"/></svg>`);
        }

        header.append(button);

        button.addEventListener('click', () => {
            // Sort A to Z unless this column is already sorted that way
            const ascending = header.getAttribute('aria-sort') !== 'ascending';
            const rows = [...body.rows];
            const order = sortOrder(rows.map((row) => row.cells[column]?.textContent ?? ''), ascending);

            for (const position of order) {
                body.append(rows[position]);
            }

            for (const other of headers) {
                other.removeAttribute('aria-sort');
            }

            header.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
        });
    }
}

/**
 * Show a card's name button and hide its inline details, when it has a details window.
 *
 * @param {HTMLElement} card The card.
 */
function initDetails(card) {
    const opener = card.querySelector('[data-fl-open]');
    const dialog = card.querySelector('[data-fl-dialog]');

    if (opener === null || dialog === null || typeof dialog.showModal !== 'function') {
        return;
    }

    // Swap the name text for the button, and the inline details for the window
    opener.hidden = false;
    card.querySelector('[data-fl-name]')?.setAttribute('hidden', '');
    card.querySelector('[data-fl-details]')?.setAttribute('hidden', '');

    // The title takes focus when the window opens, without joining the tab order
    // cspell:ignore labelledby
    const title = dialog.ownerDocument.getElementById(dialog.getAttribute('aria-labelledby') ?? '');
    title?.setAttribute('tabindex', '-1');

    opener.addEventListener('click', () => {
        dialog.showModal();
        (title ?? dialog).focus();
    });

    dialog.querySelector('[data-fl-close]')?.addEventListener('click', () => {
        dialog.close();
    });

    // A click on the backdrop, outside the window's box, closes it
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    // Keep Tab and Shift+Tab inside the window
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'Tab') {
            trapTab(dialog, event);
        }
    });

    // Escape closes the window natively; however it closes, focus goes back to the button. Chromium
    // restores focus to the button itself, but Safari does not focus a button on a click, so it
    // would have nothing to restore
    dialog.addEventListener('close', () => {
        opener.focus();
    });
}

/**
 * Move focus from the window's last control to its first on Tab, and back on Shift+Tab.
 *
 * @param {HTMLDialogElement} dialog The window.
 * @param {KeyboardEvent} event The key press.
 */
function trapTab(dialog, event) {
    const focusable = [...dialog.querySelectorAll(FOCUSABLE)].filter((element) => !element.closest('[hidden]'));
    if (focusable.length === 0) {
        event.preventDefault();

        return;
    }

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const active = dialog.ownerDocument.activeElement;
    const inside = dialog.contains(active);

    // Within the window, Tab moves as usual, from the title too; only its ends wrap
    if (event.shiftKey && (active === first || !inside)) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && (active === last || !inside)) {
        event.preventDefault();
        first.focus();
    }
}

/**
 * Show the block's filter form and filter its cards as the form changes.
 *
 * @param {HTMLElement} block The block.
 */
function initFilters(block) {
    const form = block.querySelector('[data-fl-filters]');
    if (form === null) {
        return;
    }

    const strings = JSON.parse(block.dataset.strings ?? '{}');
    const status = block.querySelector('[data-fl-status]');
    const empty = block.querySelector('[data-fl-empty]');
    const search = form.querySelector('[data-fl-search]');
    const groups = [...form.querySelectorAll('[data-fl-group]')];
    const cards = [...block.querySelectorAll('[data-fl-card]')];
    const data = cards.map((card) => ({
        search: normalizeQuery(card.dataset.search ?? ''),
        groups: groups.map((group) => (card.getAttribute(`data-fl-g-${group.dataset.flGroup}`) ?? '').split(' ').filter((position) => position !== '')),
    }));

    // Filter the cards and say how many are left, leaving focus where it is
    const apply = () => {
        const shown = visibility(data, {
            query: normalizeQuery(search?.value ?? ''),
            groups: groups.map(chosenIn),
        });
        cards.forEach((card, index) => {
            card.hidden = !shown[index];
        });

        const count = shown.filter(Boolean).length;
        if (status !== null) {
            status.textContent = statusText(strings, count, cards.length);
        }

        if (empty !== null) {
            empty.hidden = count > 0;
        }
    };

    // Search after a pause in typing, and filter at once on any other change
    let timer;
    search?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(apply, SEARCH_DELAY);
    });
    form.addEventListener('change', (event) => {
        if (event.target !== search) {
            apply();
        }
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        apply();
    });

    // A reset clears the form after its event, so filter once it has
    form.addEventListener('reset', () => {
        clearTimeout(timer);
        setTimeout(apply, 0);
    });

    // The empty message's button resets the form and returns the visitor to the search box
    block.querySelector('[data-fl-reset]')?.addEventListener('click', () => {
        form.reset();
        search?.focus();
    });

    form.hidden = false;
}

/**
 * The positions chosen in one filter group.
 *
 * @param {HTMLElement} group The group's `[data-fl-group]` element.
 * @returns {string[]} The positions.
 */
function chosenIn(group) {
    const select = group.querySelector('select');
    if (select !== null) {
        return select.value === '' ? [] : [select.value];
    }

    return [...group.querySelectorAll('input[type="checkbox"]:checked')].map((box) => box.value);
}

// Turn on the blocks once the page is parsed; a module script runs after parsing already
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initAll());
} else {
    initAll();
}
