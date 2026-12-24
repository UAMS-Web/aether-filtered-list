import { describe, expect, it } from 'vitest';
import { matches, normalizeQuery, statusText, visibility } from '../../resources/js/frontend/filter.js';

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

// cspell:ignore pharmd
