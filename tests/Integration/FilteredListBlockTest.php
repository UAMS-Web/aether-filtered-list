<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Statamic\Facades\Fieldset;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fields\Fieldset as FieldsetObject;
use Statamic\Fields\Fieldtype;
use Statamic\Fields\LabeledValue;
use Statamic\Fields\Validator;
use UAMSWeb\Aether\FilteredList\Fieldtypes\FilteredListStyle;
use UAMSWeb\Aether\FilteredList\Fieldtypes\FilteredListTable;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;
use UAMSWeb\Aether\PageBuilder\DefaultRegistrations;

/**
 * The Filtered List block is registered with the page builder, served as a
 * namespaced fieldset, and validated. tests/Integration/CardsStyleTest.php renders it.
 *
 * @command  vendor/bin/pest tests/Integration/FilteredListBlockTest.php
 */

/**
 * The block sets the page builder's picker offers, keyed by group then handle.
 *
 * @return array<array-key, mixed> The picker's groups.
 */
function pickerGroups(): array
{
    // Ask the page builder fieldtype for its sets, as the Control Panel does
    $fieldtype = new Field('page_builder', ['type' => 'aether_page_builder'])->fieldtype();
    if (! $fieldtype instanceof Fieldtype) {
        throw new RuntimeException('The page builder fieldtype did not resolve.');
    }

    $sets = $fieldtype->config('sets');

    return is_array($sets) ? $sets : [];
}

/**
 * Every block handle the picker offers, once per occurrence.
 *
 * @param  array<array-key, mixed>  $groups  The picker's groups.
 * @return list<string> The handles, repeated where a block appears twice.
 */
function pickerHandles(array $groups): array
{
    // Collect the handles of every group's sets
    $handles = [];
    foreach ($groups as $group) {
        $sets = data_get($group, 'sets');
        foreach (is_array($sets) ? array_keys($sets) : [] as $handle) {
            $handles[] = (string) $handle;
        }
    }

    return $handles;
}

/**
 * The block's fieldset, which must exist.
 */
function blockFieldset(): FieldsetObject
{
    // Find the fieldset by its namespaced handle
    $fieldset = Fieldset::find('aether-filtered-list::'.ServiceProvider::BLOCK);
    if (! $fieldset instanceof FieldsetObject) {
        throw new RuntimeException('The block fieldset is not served under the add-on namespace.');
    }

    return $fieldset;
}

/**
 * The block's Display Style field's fieldtype.
 */
function styleFieldtype(): FilteredListStyle
{
    $fieldtype = blockFieldset()->field('display_style')?->fieldtype();
    if (! $fieldtype instanceof FilteredListStyle) {
        throw new RuntimeException('The display style field is not on the add-on fieldtype.');
    }

    return $fieldtype;
}

/**
 * The values a publish form submits for a new block: each field's default.
 *
 * @return array<string, mixed> The defaults by handle.
 */
function blockDefaults(): array
{
    return [
        'display_style' => 'cards',
        'content_width' => 'wide',
        'filters_width' => 'content',
        'background_color' => 'bg-auto',
        'hide_block_heading' => false,
        'show_filters' => true,
        'more_query' => false,
    ];
}

/**
 * Validate values against the block's fields.
 *
 * @param  array<string, mixed>  $values  The block's values.
 * @return array<string, list<string>> The validation errors by field, empty when the values pass.
 */
function blockErrors(array $values): array
{
    // Validate the values the way a publish form does
    $fields = blockFieldset()->fields()->addValues($values);
    if (! $fields instanceof Fields) {
        throw new RuntimeException('The block fields did not take the values.');
    }

    try {
        $validator = $fields->validator();
        if (! $validator instanceof Validator) {
            throw new RuntimeException('The block fields gave no validator.');
        }

        $validator->validate();
    } catch (ValidationException $validationException) {
        /** @var array<string, list<string>> $errors */
        $errors = $validationException->errors();

        return $errors;
    }

    return [];
}

// The registry keys its entries by handle, so a block cannot appear twice; these tests show it is present once,
// in the right group, and a repeated registration of the same fieldset cannot add a second copy.
it('lists Filtered List once in the picker, in the Interactive group', function (): void {
    // Read the picker's groups
    $groups = pickerGroups();

    // Expect the block once, in Interactive, importing its namespaced fieldset
    expect(array_count_values(pickerHandles($groups))[ServiceProvider::BLOCK] ?? 0)->toBe(1)
        ->and(data_get($groups, ['interactive', 'sets', ServiceProvider::BLOCK]))->toBe([
            'display' => 'Filtered List',
            'instructions' => 'A searchable, filterable list of cards, a compact list or a sortable table, read from a table entry',
            'icon' => 'filter',
            'fields' => [
                ['import' => 'aether-filtered-list::uamsweb_block_filtered_list'],
                ['handle' => 'block_anchor', 'field' => 'aether-page-builder::uamsweb_common_block.block_anchor'],
            ],
        ]);
});

it('registers the block once on the page builder registry at boot', function (): void {
    // Read the registered block handles
    $handles = app(BlockRegistry::class)->handles(BlockRegistry::BLOCK);

    // Expect the block among the page builder's own, once
    expect(array_count_values($handles)[ServiceProvider::BLOCK] ?? 0)->toBe(1)
        ->and(count($handles))->toBeGreaterThan(1);
});

it('adds the block to a registry only through its own registration', function (): void {
    // A registry holding only the blocks the page builder ships, as a host without this add-on has
    $registry = new BlockRegistry;
    DefaultRegistrations::register($registry);
    $without = $registry->handles(BlockRegistry::BLOCK);

    // This add-on's registration, run twice as a second boot would
    ServiceProvider::registerWithPageBuilder($registry);
    ServiceProvider::registerWithPageBuilder($registry);

    // Expect the block absent before, then present once in the Interactive group
    expect($without)->not->toBeEmpty()->not->toContain(ServiceProvider::BLOCK)
        ->and(array_count_values($registry->handles(BlockRegistry::BLOCK))[ServiceProvider::BLOCK] ?? 0)->toBe(1)
        ->and(array_keys((array) data_get($registry->grouped(BlockRegistry::BLOCK), 'interactive.sets')))->toContain(ServiceProvider::BLOCK);
});

it('drops the block from the picker when the page builder config turns it off', function (): void {
    // Turn the block off by handle
    config()->set('aether-page-builder.blocks.disabled', [ServiceProvider::BLOCK]);

    // Expect the block gone and the other blocks still offered
    expect(pickerHandles(pickerGroups()))->not->toContain(ServiceProvider::BLOCK)
        ->not->toBeEmpty();
});

it('serves the fieldset under its namespace with the stored field handles', function (): void {
    // Expect the handles the block stores, in order
    expect(blockFieldset()->fields()->all()->keys()->all())->toBe([
        'table',
        'column_roles',
        'display_style',
        'item_singular',
        'item_plural',
        'block_heading',
        'hide_block_heading',
        'block_description',
        'show_filters',
        'options_label',
        'content_width',
        'filters_width',
        'background_color',
        'more_query',
        'more_heading',
        'more_button_text',
        'more_button_url',
        'more_button_link_description',
    ]);
});

it('gives every field a type and instructions with no em dash', function (): void {
    // Read each field
    $fields = blockFieldset()->fields()->all()->all();

    // Expect each imported field to resolve, and each to carry instructions in house style
    expect($fields)->toHaveCount(18);
    foreach ($fields as $handle => $field) {
        $instructions = $field instanceof Field ? $field->get('instructions') : null;
        expect($field)->toBeInstanceOf(Field::class)
            ->and($field instanceof Field ? $field->type() : '')->not->toBe('', "{$handle} has no type")
            ->and(is_string($instructions) ? trim($instructions) : '')->not->toBe('', "{$handle} has no instructions")
            ->and(is_string($instructions) ? $instructions : '')->not->toContain("\u{2014}");
    }
});

it('offers the display styles, widths and backgrounds of the WordPress block', function (): void {
    // Read each select field's options, the display style's from what its fieldtype gives the publish form
    $options = static fn (string $handle): array => array_column((array) blockFieldset()->field($handle)?->get('options'), 'key');
    $styles = styleFieldtype()->preload();

    // Expect each set of choices with its default
    expect($styles)->toBe(['options' => [
        ['value' => 'cards', 'label' => 'Cards with filters'],
        ['value' => 'list', 'label' => 'Compact list'],
        ['value' => 'table', 'label' => 'Sortable table'],
    ]])
        ->and(blockFieldset()->field('display_style')?->defaultValue())->toBe('cards')
        ->and($options('content_width'))->toBe(['wide', 'content'])
        ->and(blockFieldset()->field('content_width')?->defaultValue())->toBe('wide')
        ->and($options('filters_width'))->toBe(['content', 'wide'])
        ->and(blockFieldset()->field('filters_width')?->defaultValue())->toBe('content')
        ->and($options('background_color'))->toBe(['bg-auto', 'bg-white', 'bg-gray'])
        ->and(blockFieldset()->field('show_filters')?->defaultValue())->toBeTrue();
});

it('rejects a missing table, a missing heading and a description over 518 characters', function (): void {
    // A new block's values, missing the table and heading, with a description one character too long
    $errors = blockErrors([...blockDefaults(), 'table' => null, 'block_heading' => null, 'block_description' => str_repeat('a', 519)]);

    // Expect an error on each, and none on fields left at their defaults
    expect(array_keys($errors))->toEqualCanonicalizing(['table', 'block_heading', 'block_description']);
});

it('accepts a table, a heading and a 518-character description', function (): void {
    // Values that meet each rule at its limit
    $errors = blockErrors([
        ...blockDefaults(),
        'table' => ['an-entry-id'],
        'block_heading' => 'Degree Programs',
        'block_description' => str_repeat('a', 518),
    ]);

    // Expect no error
    expect($errors)->toBe([]);
});

it('asks for the button text and URL only with a link to more', function (): void {
    // A block's values; a publish form submits the link to more's fields, empty, only while they show
    $base = [...blockDefaults(), 'table' => ['an-entry-id'], 'block_heading' => 'Degree Programs'];
    $shown = ['more_heading' => null, 'more_button_text' => null, 'more_button_url' => null, 'more_button_link_description' => null];

    // Expect the button fields required with the link on, the introduction never, and nothing with it off
    expect(array_keys(blockErrors([...$base, ...$shown, 'more_query' => true])))->toEqualCanonicalizing(['more_button_text', 'more_button_url'])
        ->and(blockErrors($base))->toBe([]);
});

it('stores one table entry, chosen from existing entries', function (): void {
    // The table field
    $table = blockFieldset()->field('table');

    // Expect one entry at most, with no entry created from the field, and two rejected
    expect($table?->get('max_items'))->toBe(1)
        ->and($table?->get('create'))->toBeFalse()
        ->and(array_keys(blockErrors([...blockDefaults(), 'table' => ['a', 'b'], 'block_heading' => 'Programs'])))->toBe(['table']);
});

it('limits the table field to the collection the config names', function (): void {
    // The table field's fieldtype, and the collections it reads, which Statamic keeps protected
    $fieldtype = blockFieldset()->field('table')?->fieldtype();
    if (! $fieldtype instanceof FilteredListTable) {
        throw new RuntimeException('The table field is not on the add-on fieldtype.');
    }

    $collections = static fn (): mixed => new ReflectionMethod($fieldtype, 'getConfiguredCollections')->invoke($fieldtype);

    // Expect the configured collection, then a changed one
    expect($collections())->toBe(['tables']);

    config()->set('filtered-list.source_collection', 'program_tables');
    expect($collections())->toBe(['program_tables']);
});

it('falls back to the tables collection when the config names none', function (mixed $configured): void {
    // A source collection that is not a non-empty string
    config()->set('filtered-list.source_collection', $configured);

    // Expect the default
    expect(ServiceProvider::sourceCollection())->toBe('tables');
})->with([
    'empty' => [''],
    'null' => [null],
    'a list' => [['tables']],
]);

it('keeps the display style fieldtype out of the blueprint builder picker, and the field on it', function (): void {
    // Expect the field on the fieldtype, which styleFieldtype() throws without, hidden from the picker and drawn as a select
    expect(styleFieldtype()->selectable())->toBeFalse()
        ->and(FilteredListStyle::handle())->toBe('filtered_list_style')
        ->and(new FilteredListStyle()->component())->toBe('select');
});

it('labels a saved style by the registered label, and shows a style no longer registered as saved', function (): void {
    // Augment a built-in style and one no longer registered
    $table = styleFieldtype()->augment('table');
    $gone = styleFieldtype()->augment('gallery');

    // Expect the label for the first, and the value itself for the second
    expect($table)->toBeInstanceOf(LabeledValue::class)
        ->and($table instanceof LabeledValue ? [$table->value(), $table->label()] : [])->toBe(['table', 'Sortable table'])
        ->and($gone instanceof LabeledValue ? [$gone->value(), $gone->label()] : [])->toBe(['gallery', 'gallery']);
});

it('keeps the table fieldtype out of the blueprint builder picker', function (): void {
    // Expect the fieldtype hidden from the picker
    expect(new FilteredListTable()->selectable())->toBeFalse()
        ->and(FilteredListTable::handle())->toBe('filtered_list_table');
});
