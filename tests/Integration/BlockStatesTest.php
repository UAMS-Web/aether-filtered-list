<?php

declare(strict_types=1);

use Statamic\Facades\User;
use Statamic\Fields\Value;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\FilteredList\Tags\FilteredList;

/**
 * The Filtered List block's states: its stylesheet, its notices, how it finds its table, heading
 * and nouns, the filter limits and the roles an editor chose.
 *
 * Tables are entries held in memory and found through a partial mock of the Entry facade, so
 * nothing is written to the Stache and the tests stay safe to run in parallel. The helpers are in
 * `tests/Pest.php`.
 *
 * @command  vendor/bin/pest tests/Integration/BlockStatesTest.php
 */
beforeEach(function (): void {
    serveEntries(['t1' => tableEntry('t1', sampleRows())]);
});

it('links the block’s stylesheet first, before the form and the cards', function (): void {
    // Render the block
    $document = cardsDocument(renderCards());

    // Expect one stylesheet link, the first thing in the block, pointing at the published stylesheet
    $links = $document->querySelectorAll('link');
    $first = $document->querySelector('.uamsweb-filtered-list')?->firstElementChild;
    expect($links->length)->toBe(1)
        ->and($links->item(0)?->getAttribute('rel'))->toBe('stylesheet')
        ->and($links->item(0)?->getAttribute('href'))->toBe(ServiceProvider::stylesheetUrl())
        ->and($first?->tagName)->toBe('LINK');
});

it('shows a person who can use the Control Panel why the block cannot render, and visitors nothing', function (array $values, string $notice): void {
    // No usable table for the block
    serveEntries([
        't1' => tableEntry('t1', sampleRows()),
        'outside' => tableEntry('outside', sampleRows(), 'pages'),
        'no-name' => tableEntry('no-name', [['Location'], ['Little Rock']]),
    ]);

    // Expect nothing for a visitor and for a signed-in user without the Control Panel
    expect(trim(renderCards($values)))->toBe('');
    signIn(false);
    expect(trim(renderCards($values)))->toBe('');

    // Expect the notice for a Control Panel user, and no block
    signIn(true);
    $document = cardsDocument(renderCards($values));
    expect(texts($document, '[data-filtered-list-notice]'))->toBe([$notice])
        ->and($document->querySelector('[role="note"]'))->not->toBeNull()
        ->and($document->querySelector('section, [data-filtered-list]'))->toBeNull();
})->with([
    'no table chosen' => [['table' => []], 'Choose a table in the Filtered List block.'],
    'a deleted table' => [['table' => ['gone']], 'The Filtered List block’s table was not found. It may have been deleted.'],
    'an entry outside the tables collection' => [['table' => ['outside']], 'The Filtered List block’s table was not found. It may have been deleted.'],
    'no name column' => [['table' => ['no-name'], 'column_roles' => []], 'The Filtered List block’s table has no name column. Choose the column that holds the names under Column Roles.'],
    'no heading' => [['block_heading' => ''], 'The Filtered List block needs a heading.'],
]);

it('finds the table from an id, a list of ids, the entry, a collection of entries or a field value', function (mixed $table): void {
    // Render with the table in each shape a context gives it
    $value = match ($table) {
        'entry' => tableEntry('t1', sampleRows()),
        'collection' => collect([tableEntry('t1', sampleRows())]),
        'value' => new Value(['t1']),
        default => $table,
    };

    // Expect the cards
    expect(texts(cardsDocument(renderCards(['table' => $value])), '[data-fl-status]'))->toBe(['3 programs']);
})->with([
    'an id' => ['t1'],
    'a list of ids' => [['t1']],
    'the entry' => ['entry'],
    'a collection of entries' => ['collection'],
    'a field value' => ['value'],
]);

it('reads the heading and nouns from field values, and falls back to item and items when either noun is blank', function (array $values, string $count): void {
    // Render with the given nouns
    $document = cardsDocument(renderCards($values));

    // Expect the count to use the block's nouns, or the defaults
    expect(texts($document, '[data-fl-status]'))->toBe([$count])
        ->and(texts($document, 'h2.module-title'))->toBe(['Degree Programs']);
})->with([
    'both nouns' => [['item_singular' => new Value('program'), 'item_plural' => new Value('programs'), 'block_heading' => new Value('Degree Programs')], '3 programs'],
    'no singular' => [['item_singular' => ''], '3 items'],
    'no plural' => [['item_plural' => ''], '3 items'],
]);

it('shows a filter with as many choices as the default limit as checkboxes, and one more as a dropdown', function (): void {
    // Serve nine programs, one filter with eight places and one with nine years
    $rows = [['Program Name', 'College', 'Place', 'Year']];
    foreach (range(1, 9) as $n) {
        $rows[] = ['Program '.$n, $n % 2 === 0 ? 'College A' : 'College B', 'Place '.min($n, 8), 'Year '.$n];
    }

    serveEntries(['t1' => tableEntry('t1', $rows)]);
    config(['filtered-list.checkbox_max_choices' => null]);

    // Render with the place and year columns as filters
    $document = cardsDocument(renderCards(['column_roles' => ['programname' => 'name', 'college' => 'group', 'place' => 'filter', 'year' => 'filter']]));

    // Expect the eight places as checkboxes and the nine years in a dropdown
    expect($document->querySelectorAll('fieldset input[type="checkbox"]'))->toHaveCount(8)
        ->and(texts($document, 'fieldset legend'))->toBe(['Place'])
        ->and($document->querySelectorAll('select'))->toHaveCount(2);
});

it('reads the table from the field the config names', function (): void {
    // Serve the table under another field, and name that field in the config
    serveEntries(['t1' => tableEntry('t1', sampleRows(), field: 'rows')]);
    config(['filtered-list.table_field' => 'rows']);

    // Expect the cards
    expect(texts(cardsDocument(renderCards()), '[data-fl-status]'))->toBe(['3 programs']);
});

it('applies the roles the editor chose over the suggested ones', function (): void {
    // Render with the credential column turned from the subtitle into a fact
    $document = cardsDocument(renderCards(['column_roles' => [...sampleRoles(), 'credential' => 'fact']]));

    // Expect names without the credential
    expect(texts($document, '[data-fl-name]'))->toBe(['Medicine', 'Nursing', 'Pharmacy']);
});

it('treats an empty table id and a heading of spaces or of another type as missing', function (array $values, string $notice): void {
    // Render as an editor with the given values
    signIn(true);

    // Expect the notice
    expect(texts(cardsDocument(renderCards($values)), '[data-filtered-list-notice]'))->toBe([$notice]);
})->with([
    'an empty table id' => [['table' => ['']], 'Choose a table in the Filtered List block.'],
    'a heading of spaces' => [['block_heading' => '   '], 'The Filtered List block needs a heading.'],
    'a heading that is not text' => [['block_heading' => ['Degree Programs']], 'The Filtered List block needs a heading.'],
]);

it('gives the block exactly the panel and the notice, one of them empty', function (array $values, array $state): void {
    // Make the tag in the block's context, as Antlers does, signed in as an editor
    signIn(true);
    $tag = new FilteredList;
    $tag->setProperties(['parser' => null, 'content' => '', 'context' => [...['table' => ['t1'], 'column_roles' => sampleRoles(), 'block_heading' => 'Degree Programs'], ...$values], 'params' => [], 'tag' => 'filtered_list', 'tag_method' => 'index']);

    // Expect the two variables, with the panel's HTML reduced to whether it is there
    $actual = $tag->state();
    expect(array_keys($actual))->toBe(['filtered_list_panel', 'filtered_list_notice'])
        ->and(array_map(static fn (string $value): string => str_starts_with($value, '<div class="uamsweb-filtered-list uamsweb-filtered-list--cards"') ? 'panel' : $value, $actual))->toBe($state);
})->with([
    'a block that renders' => [[], ['filtered_list_panel' => 'panel', 'filtered_list_notice' => '']],
    'a block that cannot' => [['table' => []], ['filtered_list_panel' => '', 'filtered_list_notice' => 'Choose a table in the Filtered List block.']],
]);

// cspell:ignore programname
