<?php

declare(strict_types=1);

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\View;
use UAMSWeb\Aether\FilteredList\Display\StyleRegistry;
use UAMSWeb\Aether\FilteredList\Fieldtypes\FilteredListStyle;

/**
 * The Filtered List block's display styles: the compact list, the sortable table, and styles
 * another add-on registers or replaces, from the same table as the cards.
 *
 * Tables are entries held in memory and found through a partial mock of the Entry facade, so
 * nothing is written to the Stache and the tests stay safe to run in parallel. The helpers are in
 * `tests/Pest.php`.
 *
 * @command  vendor/bin/pest tests/Integration/DisplayStylesTest.php
 */
beforeEach(function (): void {
    serveEntries(['t1' => tableEntry('t1', sampleRows())]);
});

it('renders each display style from the same table, with the same form and the same filter attributes on every item', function (string $style, string $itemSelector): void {
    // Render the sample table in the style, and as cards
    $document = cardsDocument(renderCards(['display_style' => $style]));
    $cards = cardsDocument(renderCards());

    // Read what the script filters by from each item, and the form
    $attributes = static function (HTMLDocument $page): array {
        $read = [];
        foreach ($page->querySelectorAll('[data-fl-card]') as $element) {
            $read[] = [$element->getAttribute('data-search'), $element->getAttribute('data-fl-g-0'), $element->getAttribute('data-fl-g-1'), $element->getAttribute('data-fl-g-2')];
        }

        return $read;
    };
    $form = static function (HTMLDocument $page): string {
        $element = $page->querySelector('[data-fl-filters]');

        return $element instanceof Element ? (string) preg_replace('/filtered-list-\d+/', 'filtered-list-N', $page->saveHtml($element)) : '';
    };

    // Expect the style's root and items, three of them, filtered by the same attributes through the same form
    expect($document->querySelector('[data-filtered-list]')?->getAttribute('class'))->toBe('uamsweb-filtered-list uamsweb-filtered-list--'.$style)
        ->and($document->querySelectorAll($itemSelector)->length)->toBe(3)
        ->and($document->querySelectorAll('[data-fl-card]')->length)->toBe(3)
        ->and($attributes($document))->toBe($attributes($cards))
        ->and($form($document))->toBe($form($cards))
        ->and($form($document))->toContain('data-fl-search')
        ->and(texts($document, '[data-fl-status]'))->toBe(['3 programs']);
})->with([
    'cards' => ['cards', 'li.uamsweb-filtered-list__card[data-fl-card]'],
    'the compact list' => ['list', 'li.uamsweb-filtered-list__row[data-fl-card]'],
    'the sortable table' => ['table', 'tbody tr[data-fl-card]'],
]);

it('renders a saved style this add-on does not offer, or none, as cards', function (mixed $style): void {
    // Render the block with the style
    $document = cardsDocument(renderCards(['display_style' => $style]));

    // Expect the cards style
    expect($document->querySelector('[data-filtered-list]')?->getAttribute('class'))->toBe('uamsweb-filtered-list uamsweb-filtered-list--cards')
        ->and($document->querySelectorAll('li.uamsweb-filtered-list__card')->length)->toBe(3);
})->with([
    'a removed style' => ['gallery'],
    'a style named in capitals' => ['TABLE'],
    'an empty value' => [''],
    'a value of another type' => [['table']],
]);

it('shows each item in the compact list as its name and a one-line summary, with its details window', function (): void {
    // Render the compact list
    $document = cardsDocument(renderCards(['display_style' => 'list']));

    // Expect each row's name and summary, and a window for the rows with details
    expect(texts($document, '.uamsweb-filtered-list__row [data-fl-name]'))->toBe(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)'])
        ->and(texts($document, '.uamsweb-filtered-list__summary'))->toBe([
            'College of Medicine | On campus | 4 years',
            'College of Nursing | On campus, Online | 4 years | Evening Classes, Part Time',
            'College of Pharmacy | On campus | 4 years | Part Time',
        ])
        ->and(texts($document, '.uamsweb-filtered-list__row [data-fl-open]'))->toBe(['Nursing (BSN)', 'Pharmacy (PharmD)'])
        ->and($document->querySelectorAll('.uamsweb-filtered-list__row dialog[data-fl-dialog]')->length)->toBe(2)
        ->and(texts($document, '.uamsweb-filtered-list__row [data-fl-details] .uamsweb-filtered-list__description'))->toBe(['Become a nurse.', 'Prepare to practice pharmacy.'])
        ->and($document->querySelector('.uamsweb-filtered-list__row .uamsweb-filtered-list__facts'))->toBeNull();
});

it('shows each item in the table as a row, its name linked to its page and each cell labeled by its column', function (): void {
    // Render the table
    $document = cardsDocument(renderCards(['display_style' => 'table']));
    $table = $document->querySelector('table[data-fl-table]');
    $rows = $document->querySelectorAll('tbody tr');
    $cells = static fn (int $row): array => array_map(
        static fn (Element $cell): array => [$cell->tagName, $cell->getAttribute('role'), $cell->getAttribute('data-label'), trim((string) preg_replace('/\s+/', ' ', $cell->textContent ?? ''))],
        iterator_to_array($document->querySelectorAll('tbody tr:nth-child('.($row + 1).') > *')),
    );

    // Expect the caption, the explicit roles, a sortable header per column with the noun for the names, and no sort buttons yet
    expect($table?->getAttribute('role'))->toBe('table')
        ->and(texts($document, 'caption'))->toBe(['Degree Programs'])
        ->and(texts($document, 'thead th[role="columnheader"][scope="col"][data-fl-sort]'))->toBe(['Program', 'College', 'Format', 'Length', 'Options'])
        ->and(array_map(static fn (Element $header): ?string => $header->getAttribute('data-fl-sort'), iterator_to_array($document->querySelectorAll('thead th'))))->toBe(['0', '1', '2', '3', '4'])
        ->and($document->querySelectorAll('thead[role="rowgroup"] tr[role="row"], tbody[role="rowgroup"]')->length)->toBe(2)
        ->and($document->querySelector('thead button'))->toBeNull()
        ->and($rows->length)->toBe(3);

    // Expect each row's name header and cells, with the page link only where the item has one
    expect($cells(0))->toBe([
        ['TH', 'rowheader', 'Program', 'Medicine (MD)'],
        ['TD', 'cell', 'College', 'College of Medicine'],
        ['TD', 'cell', 'Format', 'On campus'],
        ['TD', 'cell', 'Length', '4 years'],
        ['TD', 'cell', 'Options', ''],
    ])
        ->and($cells(1)[4])->toBe(['TD', 'cell', 'Options', 'Evening Classes, Part Time'])
        ->and($rows->item(0)?->querySelector('a'))->toBeNull()
        ->and($rows->item(1)?->querySelector('th a')?->getAttribute('href'))->toBe('/nursing')
        ->and(texts($document, 'tbody th a'))->toBe(['Nursing (BSN)', 'Pharmacy (PharmD)'])
        ->and($document->querySelector('tbody td:empty'))->not->toBeNull()
        ->and($document->querySelector('dialog'))->toBeNull();
});

// cspell:ignore école écoles
it('names the table’s first column with the block’s singular noun, capitalized', function (array $values, string $header): void {
    // Render the table with the nouns
    $document = cardsDocument(renderCards(['display_style' => 'table', ...$values]));

    // Expect the first header and each row's label
    expect(texts($document, 'thead th')[0])->toBe($header)
        ->and($document->querySelector('tbody th')?->getAttribute('data-label'))->toBe($header);
})->with([
    'a noun' => [['item_singular' => 'program', 'item_plural' => 'programs'], 'Program'],
    'no noun' => [['item_singular' => '', 'item_plural' => ''], 'Item'],
    'a noun starting with an accented letter' => [['item_singular' => 'école', 'item_plural' => 'écoles'], 'École'],
]);

it('offers a style another add-on registers in the select, and renders it through its view inside the block', function (): void {
    // Register a style whose view lives in a fixture namespace, as another add-on's provider would
    View::addNamespace('fl-test', __DIR__.'/../Fixtures/views');
    app(StyleRegistry::class)->register('gallery', 'Photo gallery', 'fl-test::gallery');

    // Read the select's options, then render the block in the style
    $options = new ReflectionMethod(FilteredListStyle::class, 'getOptions')->invoke(new FilteredListStyle);
    if (! is_array($options)) {
        throw new RuntimeException('The display style fieldtype gave no options.');
    }

    $document = cardsDocument(renderCards(['display_style' => 'gallery']));
    $cards = cardsDocument(renderCards());
    $attributes = static fn (HTMLDocument $page): array => array_map(
        static fn (Element $item): ?string => $item->getAttribute('data-search'),
        iterator_to_array($page->querySelectorAll('[data-fl-card]')),
    );

    // Expect the style last in the select, and its view's items inside the block, after the form, with the same filter attributes
    expect(array_column($options, 'label', 'value'))->toBe(['cards' => 'Cards with filters', 'list' => 'Compact list', 'table' => 'Sortable table', 'gallery' => 'Photo gallery'])
        ->and($document->querySelector('[data-filtered-list]')?->getAttribute('class'))->toBe('uamsweb-filtered-list uamsweb-filtered-list--gallery')
        ->and(texts($document, '[data-filtered-list] [data-fl-filters] ~ .test-gallery figcaption'))->toBe([
            'Medicine: College of Medicine | On campus | 4 years',
            'Nursing: College of Nursing | On campus, Online | 4 years | Evening Classes, Part Time',
            'Pharmacy: College of Pharmacy | On campus | 4 years | Part Time',
        ])
        ->and($attributes($document))->toBe($attributes($cards))
        ->and($document->querySelector('.uamsweb-filtered-list__card'))->toBeNull();
});

it('renders a registered style whose view is missing as cards', function (): void {
    // Register a style whose view does not exist
    app(StyleRegistry::class)->register('gallery', 'Photo gallery', 'fl-missing::gallery');

    // Render the block in the style
    $document = cardsDocument(renderCards(['display_style' => 'gallery']));

    // Expect the cards style
    expect($document->querySelector('[data-filtered-list]')?->getAttribute('class'))->toBe('uamsweb-filtered-list uamsweb-filtered-list--cards')
        ->and($document->querySelectorAll('li.uamsweb-filtered-list__card')->length)->toBe(3);
});

it('renders a built-in style another add-on replaced through the replacing view', function (): void {
    // Replace the compact list with the fixture view
    View::addNamespace('fl-test', __DIR__.'/../Fixtures/views');
    app(StyleRegistry::class)->register('list', 'Plain list', 'fl-test::gallery');

    // Render the block in the list style
    $document = cardsDocument(renderCards(['display_style' => 'list']));

    // Expect the replacing view's items, not the list rows
    expect($document->querySelectorAll('.test-gallery figure[data-fl-card]')->length)->toBe(3)
        ->and($document->querySelector('.uamsweb-filtered-list__row'))->toBeNull();
});
