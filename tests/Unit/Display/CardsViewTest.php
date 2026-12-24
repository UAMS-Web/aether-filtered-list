<?php

declare(strict_types=1);

use UAMSWeb\Aether\FilteredList\Display\CardsView;
use UAMSWeb\Aether\FilteredList\Display\FilterGroup;
use UAMSWeb\Aether\FilteredList\Table\Column;
use UAMSWeb\Aether\FilteredList\Table\Item;

/**
 * `CardsView` works out the filter groups, each card's facts and the attributes the script reads.
 *
 * @command  vendor/bin/pest tests/Unit/Display/CardsViewTest.php
 */

/**
 * A column with a role.
 */
function column(string $key, string $label, int $index, string $role): Column
{
    return new Column(key: $key, label: $label, index: $index, role: $role, suggested: $role);
}

/**
 * Columns for every role the cards show, in table order: a fact, an option, a filter, the group,
 * a second option and a hidden column.
 *
 * @return list<Column> The columns.
 */
function viewColumns(): array
{
    return [
        column('length', 'Length', 0, Column::FACT),
        column('evening', 'Evening', 1, Column::OPTION),
        column('format', 'Format', 2, Column::FILTER),
        column('college', 'College', 3, Column::GROUP),
        column('weekend', 'Weekend', 4, Column::OPTION),
        column('notes', 'Notes', 5, Column::HIDDEN),
    ];
}

/**
 * Items spread over the columns above.
 *
 * @return list<Item> The items.
 */
function viewItems(): array
{
    return [
        new Item(name: 'A', group: 'Nursing', values: ['format' => ['Online', 'Item 10'], 'length' => ['2 years']], options: ['Evening', 'Weekend']),
        new Item(name: 'B', group: 'nursing', values: ['format' => ['online', 'Item 2']], options: ['Weekend']),
        new Item(name: 'C', group: 'Medicine', values: ['format' => ['Online']]),
    ];
}

it('puts the group dropdown first, then each filter, then the options where the first option column stands', function (): void {
    // Work out the groups with a generous checkbox limit
    $groups = CardsView::groups(viewItems(), viewColumns(), 'Schedule', 8);

    // Expect the group, the format filter and the options, each with its source and choices
    expect(array_map(static fn (FilterGroup $group): array => [$group->id, $group->label, $group->dropdown, $group->source, $group->key, $group->choices], $groups))->toBe([
        ['group', 'College', true, FilterGroup::SOURCE_GROUP, '', ['Medicine', 'Nursing']],
        ['options', 'Schedule', false, FilterGroup::SOURCE_OPTIONS, '', ['Evening', 'Weekend']],
        ['f-format', 'Format', false, FilterGroup::SOURCE_VALUES, 'format', ['Item 2', 'Item 10', 'Online']],
    ]);
});

it('makes a filter a dropdown only past the checkbox limit', function (int $limit, bool $dropdown): void {
    // Work out the format filter, which has three choices
    $groups = CardsView::groups(viewItems(), viewColumns(), 'Options', $limit);

    // Expect a dropdown only when three is more than the limit
    expect($groups[2]->dropdown)->toBe($dropdown);
})->with([
    'under the limit' => [4, false],
    'at the limit' => [3, false],
    'over the limit' => [2, true],
]);

it('offers only the options some item says yes to, and leaves out a group with one choice', function (): void {
    // Items in one college, saying yes to Weekend alone
    $items = [
        new Item(name: 'A', group: 'Nursing', values: ['format' => ['Online']], options: ['Weekend']),
        new Item(name: 'B', group: 'Nursing', values: ['format' => ['Hybrid']], options: ['Weekend']),
    ];

    // Expect only the format filter, the one group with two choices
    $groups = CardsView::groups($items, viewColumns(), 'Options', 8);
    expect(array_map(static fn (FilterGroup $group): string => $group->id, $groups))->toBe(['f-format']);
});

it('lists a card’s facts in column order, with the options as one fact', function (): void {
    // Expect the length, the options at the first option column, then the format
    expect(CardsView::facts(viewItems()[0], viewColumns(), 'Schedule'))->toBe([
        ['label' => 'Length', 'values' => ['2 years']],
        ['label' => 'Schedule', 'values' => ['Evening', 'Weekend']],
        ['label' => 'Format', 'values' => ['Online', 'Item 10']],
    ])
        ->and(CardsView::facts(viewItems()[2], viewColumns(), 'Schedule'))->toBe([
            ['label' => 'Format', 'values' => ['Online']],
        ]);
});

it('gives an item its choices in each kind of group', function (): void {
    // One group of each source
    $group = new FilterGroup('group', 'College', true, FilterGroup::SOURCE_GROUP, '', []);
    $options = new FilterGroup('options', 'Options', false, FilterGroup::SOURCE_OPTIONS, '', []);
    $values = new FilterGroup('f-format', 'Format', false, FilterGroup::SOURCE_VALUES, 'format', []);
    $item = viewItems()[0];

    // Expect the group, the options and the column's values, and no group for an item with none
    expect(CardsView::itemChoices($item, $group))->toBe(['Nursing'])
        ->and(CardsView::itemChoices($item, $options))->toBe(['Evening', 'Weekend'])
        ->and(CardsView::itemChoices($item, $values))->toBe(['Online', 'Item 10'])
        ->and(CardsView::itemChoices(new Item(name: 'D'), $group))->toBe([]);
});

it('writes an item’s choices as positions in each group, whatever their case', function (): void {
    // The groups of the sample items
    $groups = CardsView::groups(viewItems(), viewColumns(), 'Options', 8);

    // Expect B's college, options and formats as positions, and its search text
    expect(CardsView::itemAttributes(viewItems()[1], $groups))->toBe([
        'data-search' => 'b nursing online item 2 weekend',
        'data-fl-g-0' => '1',
        'data-fl-g-1' => '1',
        'data-fl-g-2' => '0 2',
    ]);
});

it('keeps the spelling used most, or the first used equally, and a numeric spelling as text', function (): void {
    // Expect one value per spelling, in first-seen order
    expect(CardsView::mergeSpellings(['online', 'Online', 'Online', 'Hybrid', 'hybrid', '2024']))->toBe(['Online', 'Hybrid', '2024'])
        ->and(CardsView::groupNames([new Item(name: 'A', group: 'b'), new Item(name: 'B'), new Item(name: 'C', group: 'A')]))->toBe(['A', 'b']);
});

it('summarizes an item for the compact list as its group, then each fact’s values, between bars', function (): void {
    // Summarize an item with a group, facts and options, one with none of them, and one with a fact but no group
    $summary = CardsView::summary(viewItems()[0], viewColumns(), 'Schedule');
    $bare = CardsView::summary(new Item(name: 'D'), viewColumns(), 'Schedule');

    // Expect the group, the length, the options and the format in column order, nothing for the bare item, and no empty group before the lone fact
    expect($summary)->toBe('Nursing | 2 years | Evening, Weekend | Online, Item 10')
        ->and($bare)->toBe('')
        ->and(CardsView::summary(viewItems()[2], viewColumns(), 'Schedule'))->toBe('Medicine | Online')
        ->and(CardsView::summary(new Item(name: 'E', values: ['length' => ['3 years']]), viewColumns(), 'Schedule'))->toBe('3 years');
});

it('gives the table a column per group, subgroup, filter and fact, and the options once, in column order', function (): void {
    // Work out the headers for the view columns with a subgroup added after the group
    $columns = viewColumns();
    array_splice($columns, 4, 0, [column('program', 'Program', 6, Column::SUBGROUP)]);
    $headers = CardsView::tableHeaders($columns, 'Schedule');

    // Expect the length, the options where the first option stands, the format, the group and the subgroup
    expect($headers)->toBe([
        ['key' => 'column:length', 'label' => 'Length'],
        ['key' => 'role:option', 'label' => 'Schedule'],
        ['key' => 'column:format', 'label' => 'Format'],
        ['key' => 'role:group', 'label' => 'College'],
        ['key' => 'role:subgroup', 'label' => 'Program'],
    ]);
});

it('fills each table cell from the item, joining several values with commas', function (string $key, string $expected): void {
    // Read one item's cell for the key
    $item = new Item(name: 'A', group: 'Nursing', subgroup: 'BSN', values: ['format' => ['Online', 'On campus']], options: ['Evening', 'Weekend']);

    // Expect the cell's text
    expect(CardsView::tableCell($item, $key))->toBe($expected);
})->with([
    'the group' => ['role:group', 'Nursing'],
    'the subgroup' => ['role:subgroup', 'BSN'],
    'the options' => ['role:option', 'Evening, Weekend'],
    'a filter column' => ['column:format', 'Online, On campus'],
    'a column the item has no value in' => ['column:length', ''],
]);

it('keeps a filter column headed like a role apart from that role’s column', function (): void {
    // A filter column whose key is "group", beside the real group column, and a fact keyed "options"
    $columns = [
        column('college', 'College', 0, Column::GROUP),
        column('group', 'Group', 1, Column::FILTER),
        column('options', 'Options', 2, Column::FACT),
        column('evening', 'Evening', 3, Column::OPTION),
    ];
    $item = new Item(name: 'A', group: 'Nursing', values: ['group' => ['Cohort 2'], 'options' => ['Closed']], options: ['Evening']);

    // Expect each column to show its own value
    $cells = array_map(static fn (array $header): string => CardsView::tableCell($item, $header['key']), CardsView::tableHeaders($columns, 'Schedule'));
    expect($cells)->toBe(['Nursing', 'Cohort 2', 'Closed', 'Evening']);
});
