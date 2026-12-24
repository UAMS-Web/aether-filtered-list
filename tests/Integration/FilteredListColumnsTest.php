<?php

declare(strict_types=1);

use Statamic\Fields\Field;
use UAMSWeb\Aether\FilteredList\Fieldtypes\FilteredListColumns;
use UAMSWeb\Aether\FilteredList\Table\Column;

/**
 * The column roles fieldtype: what it stores, what it gives the Control Panel component, and
 * where the block's fieldset uses it.
 *
 * @command  vendor/bin/pest tests/Integration/FilteredListColumnsTest.php
 */

/**
 * The fieldtype as the block's fieldset configures it, or with the given config.
 *
 * @param  array<string, mixed>  $config  The field's config.
 */
function columnsFieldtype(array $config = ['source_field' => 'table']): FilteredListColumns
{
    $fieldtype = new Field('column_roles', ['type' => 'filtered_list_columns', ...$config])->fieldtype();
    if (! $fieldtype instanceof FilteredListColumns) {
        throw new RuntimeException('The column roles fieldtype did not resolve.');
    }

    return $fieldtype;
}

it('stores only known roles under column keys, and nothing when none is chosen', function (mixed $submitted, ?array $stored): void {
    // Expect the submitted value cleaned to the roles an editor chose
    expect(columnsFieldtype()->process($submitted))->toBe($stored);
})->with([
    'one change' => [['location' => 'filter'], ['location' => 'filter']],
    'two changes' => [['location' => 'filter', 'college' => 'hidden'], ['location' => 'filter', 'college' => 'hidden']],
    'an unknown role' => [['location' => 'banner', 'college' => 'group'], ['college' => 'group']],
    'a header of digits alone, which PHP keys as an integer' => [json_decode('{"2024":"filter"}', true), [2024 => 'filter']],
    'an empty key' => [['' => 'filter'], null],
    'a role that is not a string' => [['location' => ['filter']], null],
    'nothing chosen' => [[], null],
    'no value' => [null, null],
    'a string' => ['filter', null],
]);

it('gives the component the stored roles, cleaned, and an empty map for none', function (): void {
    // Expect a stored map kept, and anything else read as no choices
    expect(columnsFieldtype()->preProcess(['location' => 'filter', 'notes' => 'banner']))->toBe(['location' => 'filter'])
        ->and(columnsFieldtype()->preProcess(null))->toBe([]);
});

it('preloads the columns route, every role with its label, and the field holding the table', function (): void {
    // Read what the component starts with
    $meta = columnsFieldtype()->preload();

    // Expect the route with a placeholder for the entry, the eleven roles in order, the single roles, and the sibling field
    expect($meta['url'])->toEndWith('/cp/filtered-list/tables/__entry__/columns')
        ->and($meta['singleRoles'])->toBe(Column::singleRoles())
        ->and(array_column($meta['roles'], 'value'))->toBe(Column::roles())
        ->and(array_column($meta['roles'], 'label'))->toBe(['Name', 'Subtitle', 'Group', 'Subgroup', 'Filter', 'Fact', 'Yes/no option', 'Description', 'Page link', 'Search keywords', 'Do not use'])
        ->and($meta['tableField'])->toBe('table');
});

it('reads the sibling field the config names, falling back to table', function (mixed $configured, string $expected): void {
    // Expect the configured field, or table when the option is not a non-empty string
    expect(columnsFieldtype(['source_field' => $configured])->preload()['tableField'])->toBe($expected);
})->with([
    'another field' => ['program_table', 'program_table'],
    'empty' => ['', 'table'],
    'not a string' => [['table'], 'table'],
    'missing' => [null, 'table'],
]);

it('renders through its own component and stays out of the blueprint builder picker', function (): void {
    // Expect the Vue component name the Control Panel registers, and the fieldtype hidden from the picker
    expect(columnsFieldtype()->component())->toBe('filtered_list_columns')
        ->and(FilteredListColumns::handle())->toBe('filtered_list_columns')
        ->and(columnsFieldtype()->selectable())->toBeFalse();
});

it('labels every role the data layer defines, in its order', function (): void {
    // Expect the labels to cover exactly the roles, in roles() order
    expect(array_keys(Column::labels()))->toBe(Column::roles());
});
