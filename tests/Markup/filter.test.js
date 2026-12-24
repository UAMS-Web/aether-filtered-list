import { describe, expect, it } from 'vitest';
import { matches, normalizeQuery, sortOrder, statusText, visibility } from '../../resources/js/frontend/filter.js';

/**
 * The search and filter rules, with no DOM.
 */
const strings = { showing: 'Showing :shown of :total programs', all: 'Showing all :total programs' };

/**
 * A card with the given search text and group positions.
 *
 * @param {string} search The search text.
 * @param {string[][]} groups The positions held in each group.
 * @returns {{search: string, groups: string[][]}} The card.
 */
function card(search, groups) {
    return { search, groups };
}

const cards = [
    card('pharmacy pharmd college of pharmacy on campus', [['2'], ['0']]),
    card('nursing bsn college of nursing on campus online', [['1'], ['0', '1']]),
    card('medicine md college of medicine online', [['0'], ['1']]),
];

describe('normalizeQuery', () => {
    it('trims, lowercases and makes runs of spaces one', () => {
        expect(normalizeQuery('  On   CAMPUS \t')).toBe('on campus');
        expect(normalizeQuery('')).toBe('');
    });
});

describe('matches', () => {
    it('shows every card when nothing is chosen', () => {
        expect(visibility(cards, { query: '', groups: [[], []] })).toEqual([true, true, true]);
    });

    it('shows the cards whose search text holds the query anywhere', () => {
        expect(visibility(cards, { query: 'college of n', groups: [[], []] })).toEqual([false, true, false]);
        expect(visibility(cards, { query: 'online', groups: [[], []] })).toEqual([false, true, true]);
    });

    it('widens the list with each choice made in one group (or)', () => {
        expect(visibility(cards, { query: '', groups: [['2'], []] })).toEqual([true, false, false]);
        expect(visibility(cards, { query: '', groups: [['2', '0'], []] })).toEqual([true, false, true]);
    });

    it('narrows the list with each group a choice is made in (and)', () => {
        expect(visibility(cards, { query: '', groups: [[], ['1']] })).toEqual([false, true, true]);
        expect(visibility(cards, { query: '', groups: [['1', '2'], ['1']] })).toEqual([false, true, false]);
    });

    it('applies the search and the filters together', () => {
        expect(visibility(cards, { query: 'medicine', groups: [[], ['0']] })).toEqual([false, false, false]);
        expect(visibility(cards, { query: 'nursing', groups: [[], ['1']] })).toEqual([false, true, false]);
    });

    it('treats a card with no choice in a group as outside every choice of that group', () => {
        expect(matches(card('x', [[]]), { query: '', groups: [['0']] })).toBe(false);
        expect(matches(card('x', []), { query: '', groups: [['0']] })).toBe(false);
        expect(matches(card('x', []), { query: '', groups: [[]] })).toBe(true);
    });

    it('shows nothing when no card matches, which is the empty state', () => {
        expect(visibility(cards, { query: 'dentistry', groups: [[], []] })).toEqual([false, false, false]);
    });
});

describe('statusText', () => {
    it('says how many of the total are shown, in the block’s words', () => {
        expect(statusText(strings, 2, 3)).toBe('Showing 2 of 3 programs');
        expect(statusText(strings, 0, 3)).toBe('Showing 0 of 3 programs');
    });

    it('says all are shown when none is hidden', () => {
        expect(statusText(strings, 3, 3)).toBe('Showing all 3 programs');
    });
});

describe('sortOrder', () => {
    it('orders numbers inside the text by value, not digit by digit', () => {
        // Sort lengths and item numbers whose digit order differs from their value
        const texts = ['10 years', '2 years', 'Item 10', 'Item 9', '1 year'];

        // Expect each by value
        expect(sortOrder(texts, true).map((position) => texts[position])).toEqual(['1 year', '2 years', '10 years', 'Item 9', 'Item 10']);
    });

    it('ignores case and accents', () => {
        // Sort names that differ in case and accent
        const texts = ['nursing', 'Medicine', 'école', 'Pharmacy', 'Ecology'];

        // Expect alphabetical order as a reader sees it
        expect(sortOrder(texts, true).map((position) => texts[position])).toEqual(['école', 'Ecology', 'Medicine', 'nursing', 'Pharmacy']);
    });

    it('reverses for descending, and keeps equal cells in their current order either way', () => {
        // Sort cells where two pairs compare equal
        const texts = ['B', 'a', 'b', 'A', 'C'];

        // Expect the equal cells, A and a, B and b, in the order they had
        expect(sortOrder(texts, true)).toEqual([1, 3, 0, 2, 4]);
        expect(sortOrder(texts, false)).toEqual([4, 0, 2, 1, 3]);
    });

    it('ignores the whitespace around a cell’s text, and puts empty cells first going up', () => {
        // Sort cells with padding, and an empty one
        const texts = ['  Online\n', '', 'Hybrid'];

        // Expect the empty cell first, then the trimmed texts in order
        expect(sortOrder(texts, true)).toEqual([1, 2, 0]);
    });
});

// cspell:ignore pharmd école
