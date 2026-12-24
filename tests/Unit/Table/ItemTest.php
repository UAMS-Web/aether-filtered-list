<?php

declare(strict_types=1);

use UAMSWeb\Aether\FilteredList\Table\Column;
use UAMSWeb\Aether\FilteredList\Table\Item;

/**
 * `Item` and `Column` hold what the parser read, and the item answers the questions the views ask.
 *
 * @command  vendor/bin/pest tests/Unit/Table/ItemTest.php
 */
it('shows the subtitle after the name when there is one', function (): void {
    // Expect the subtitle in parentheses, and the bare name without one
    expect(new Item(name: 'Nursing', subtitle: 'BSN')->displayName())->toBe('Nursing (BSN)')
        ->and(new Item(name: 'Nursing')->displayName())->toBe('Nursing');
});

it("returns an item's values in a column, or none", function (): void {
    // An item with values in one column
    $item = new Item(name: 'A', values: ['campus' => ['North', 'South']]);

    // Expect the values, and none for another column
    expect($item->valuesFor('campus'))->toBe(['North', 'South'])
        ->and($item->valuesFor('level'))->toBe([]);
});

it('leaves empty fields out of the search text', function (): void {
    // An item with only a name and an option
    $item = new Item(name: 'Nursing', values: ['level' => ['A', 'B'], 'empty' => []], options: ['Online', 'Hybrid']);

    // Expect single spaces between the fields that hold text
    expect($item->searchText())->toBe('nursing a b online hybrid')
        ->and(new Item(name: 'Ä Name')->searchText())->toBe('ä name');
});

it('lists every role, and the roles one column at most can hold', function (): void {
    // Expect the role handles in the order the editor lists them
    expect(Column::roles())->toBe(['name', 'subtitle', 'group', 'subgroup', 'filter', 'fact', 'option', 'description', 'url', 'keywords', 'hidden'])
        ->and(Column::singleRoles())->toBe(['name', 'subtitle', 'group', 'subgroup', 'description', 'url', 'keywords']);
});

it('leaves every optional field empty by default', function (): void {
    // An item with a name alone
    $item = new Item(name: 'A');

    // Expect every other field empty
    expect([$item->subtitle, $item->group, $item->subgroup, $item->description, $item->url, $item->keywords])->toBe(['', '', '', '', '', ''])
        ->and([$item->values, $item->options])->toBe([[], []]);
});
