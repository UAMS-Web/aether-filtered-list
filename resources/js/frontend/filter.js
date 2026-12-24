/**
 * The Filtered List block's search and filter rules, with no DOM: the script in
 * `filtered-list.js` reads the cards and the form into these shapes and applies the result.
 *
 * A card is `{ search, groups }`: its lowercased search text, and for each filter group the
 * positions of the group's choices the card holds. A selection is `{ query, groups }`: the
 * search text, and for each filter group the positions chosen, empty when none is.
 */

/**
 * Text trimmed, lowercased and with its runs of spaces made one, so what a visitor types and a
 * card's search text compare alike.
 *
 * @param {string} text What the visitor typed.
 * @returns {string} The text to look for.
 */
export function normalizeQuery(text) {
    return text.trim().toLowerCase().replace(/\s+/g, ' ');
}

/**
 * Whether a card matches the selection: its search text holds the query, and in every group
 * with a choice made it holds at least one of the choices. Choices in one group widen the
 * list (or), and each group with a choice narrows it (and).
 *
 * @param {{search: string, groups: string[][]}} card The card.
 * @param {{query: string, groups: string[][]}} selection The selection.
 * @returns {boolean} Whether the card is shown.
 */
export function matches(card, selection) {
    if (selection.query !== '' && !card.search.includes(selection.query)) {
        return false;
    }

    return selection.groups.every((chosen, index) => chosen.length === 0 || chosen.some((position) => (card.groups[index] ?? []).includes(position)));
}

/**
 * Which cards the selection shows.
 *
 * @param {{search: string, groups: string[][]}[]} cards The cards.
 * @param {{query: string, groups: string[][]}} selection The selection.
 * @returns {boolean[]} For each card, whether it is shown.
 */
export function visibility(cards, selection) {
    return cards.map((card) => matches(card, selection));
}

/**
 * The status line for a count, in the block's own words.
 *
 * @param {{showing: string, all: string}} strings The block's sentences, with `:shown` and `:total` in them.
 * @param {number} shown How many cards are shown.
 * @param {number} total How many cards there are.
 * @returns {string} The line.
 */
export function statusText(strings, shown, total) {
    const sentence = shown === total ? strings.all : strings.showing;

    return sentence.replace(':shown', String(shown)).replace(':total', String(total));
}
