<?php

declare(strict_types=1);

use Illuminate\Support\Facades\View;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\FilteredList\Tags\FilteredList;

/**
 * The Filtered List block's cards style, rendered through the block's view and the page builder's
 * wrappers as a page renders it, and the pages the accessibility checks read.
 *
 * Tables are entries held in memory and found through a partial mock of the Entry facade, so
 * nothing is written to the Stache and the tests stay safe to run in parallel. The helpers are in
 * `tests/Pest.php`.
 *
 * @command  vendor/bin/pest tests/Integration/CardsStyleTest.php
 */
beforeEach(function (): void {
    serveEntries(['t1' => tableEntry('t1', sampleRows())]);
});

it('renders a card for each named row, in natural order, under the block heading', function (): void {
    // Render the sample table
    $document = cardsDocument(renderCards());

    // Expect the level-two block heading, and a level-three name for each named row
    expect(texts($document, 'h2.module-title'))->toBe(['Degree Programs'])
        ->and(texts($document, 'li.uamsweb-filtered-list__card h3 [data-fl-name]'))->toBe(['Medicine (MD)', 'Nursing (BSN)', 'Pharmacy (PharmD)'])
        ->and(texts($document, '.uamsweb-filtered-list__item-group'))->toBe(['College of Medicine', 'College of Nursing', 'College of Pharmacy'])
        ->and(texts($document, '[data-fl-status]'))->toBe(['3 programs'])
        ->and(renderCards())->not->toContain('A row with no name');
});

it('lists each card’s facts in column order, with the yes options as one fact', function (): void {
    // Render the sample table
    $document = cardsDocument(renderCards());

    // Expect Nursing's format values, its length and its two yes options
    $nursing = $document->querySelectorAll('li.uamsweb-filtered-list__card')->item(1);
    expect($nursing)->not->toBeNull();
    $facts = [];
    foreach ($nursing?->querySelectorAll('.uamsweb-filtered-list__fact') ?? [] as $fact) {
        $facts[trim($fact->querySelector('dt')->textContent ?? '')] = trim($fact->querySelector('dd')->textContent ?? '');
    }

    expect($facts)->toBe(['Format' => 'On campus, Online', 'Length' => '4 years', 'Options' => 'Evening Classes, Part Time']);
});

it('renders the filter form: search, the group dropdown, a checkbox group per filter, the options and Reset', function (): void {
    // Render the sample table
    $document = cardsDocument(renderCards());
    $form = $document->querySelector('form[data-fl-filters]');

    // Expect the hidden search form, labelled with the plural noun
    expect($form?->getAttribute('role'))->toBe('search')
        ->and($form?->getAttribute('aria-label'))->toBe('Filter Degree Programs')
        ->and($form?->hasAttribute('hidden'))->toBeTrue()
        ->and(texts($document, 'label[for$="-search"]'))->toBe(['Search programs']);

    // Expect the group dropdown first, then the format checkboxes, then the options
    expect(texts($document, '[data-fl-group] > label, [data-fl-group] > legend'))->toBe(['College', 'Format', 'Options'])
        ->and(texts($document, '[data-fl-group="0"] option'))->toBe(['All', 'College of Medicine', 'College of Nursing', 'College of Pharmacy'])
        ->and(texts($document, '[data-fl-group="1"] input[type="checkbox"] + label'))->toBe(['On campus', 'Online'])
        ->and(texts($document, '[data-fl-group="2"] input[type="checkbox"] + label'))->toBe(['Evening Classes', 'Part Time'])
        ->and(texts($document, 'form button[type="reset"]'))->toBe(['Reset filters']);

    // Expect each checkbox labelled by its own id
    foreach ($document->querySelectorAll('form input[type="checkbox"]') as $box) {
        expect($document->querySelectorAll('label[for="'.$box->getAttribute('id').'"]')->length)->toBe(1);
    }
});

it('marks each card with its search text and its choices in each filter group', function (): void {
    // Render the sample table
    $nursing = cardsDocument(renderCards())->querySelectorAll('li[data-fl-card]')->item(1);

    // Expect the positions of Nursing's college, formats and options
    expect($nursing?->getAttribute('data-search'))->toContain('nursing (bsn)')->toContain('college of nursing')
        ->and($nursing?->getAttribute('data-fl-g-0'))->toBe('1')
        ->and($nursing?->getAttribute('data-fl-g-1'))->toBe('0 1')
        ->and($nursing?->getAttribute('data-fl-g-2'))->toBe('0 1');
});

it('gives a card with details a details window, and shows the details inline without JavaScript', function (): void {
    // Render the sample table
    $document = cardsDocument(renderCards());
    $cards = $document->querySelectorAll('li[data-fl-card]');
    $pharmacy = $cards->item(2);
    $button = $pharmacy?->querySelector('button[data-fl-open]');
    $dialog = $pharmacy?->querySelector('dialog[data-fl-dialog]');

    // Expect a hidden name button controlling the card's own dialog
    expect($button?->hasAttribute('hidden'))->toBeTrue()
        ->and($button?->getAttribute('aria-haspopup'))->toBe('dialog')
        ->and($button?->getAttribute('aria-controls'))->toBe($dialog?->getAttribute('id'));

    // Expect the dialog titled by the item's name, holding the description and the named link
    $title = $document->getElementById((string) $dialog?->getAttribute('aria-labelledby'));
    expect(trim($title->textContent ?? ''))->toBe('Pharmacy (PharmD)')
        ->and(texts($document, '#'.$dialog?->getAttribute('id').' .uamsweb-filtered-list__description'))->toBe(['Prepare to practice pharmacy.'])
        ->and($dialog?->querySelector('a')?->getAttribute('href'))->toBe('https://example.edu/pharmacy')
        ->and(trim($dialog?->querySelector('a')->textContent ?? ''))->toBe('Visit the page for Pharmacy (PharmD)')
        ->and(trim($dialog?->querySelector('button[data-fl-close]')->textContent ?? ''))->toBe('Close');

    // Expect the same details shown on the card, not hidden
    $inline = $pharmacy?->querySelector('[data-fl-details]');
    expect($inline?->hasAttribute('hidden'))->toBeFalse()
        ->and(trim($inline?->querySelector('a')->textContent ?? ''))->toBe('Visit the page for Pharmacy (PharmD)');

    // Expect no window, button or details for a card with neither a description nor a page
    $medicine = $cards->item(0);
    expect($medicine?->querySelector('dialog'))->toBeNull()
        ->and($medicine?->querySelector('button'))->toBeNull()
        ->and($medicine?->querySelector('[data-fl-details]'))->toBeNull();

    // Expect every id on the page to be unique
    $ids = [];
    foreach ($document->querySelectorAll('[id]') as $element) {
        $ids[] = $element->getAttribute('id');
    }

    expect($ids)->toBe(array_values(array_unique($ids)));
});

it('leaves out a filter with a single choice, and Reset with no filter left', function (): void {
    // Every program in one college, one format and no options
    serveEntries(['t1' => tableEntry('t1', [
        ['Program Name', 'College', 'Format'],
        ['Nursing', 'College of Nursing', 'Online'],
        ['Nursing (RN to BSN)', 'college of nursing', 'Online'],
    ])]);
    $document = cardsDocument(renderCards(['column_roles' => ['college' => 'group', 'format' => 'filter']]));

    // Expect the search box alone, no Reset, and the empty state offering Clear search
    expect($document->querySelectorAll('[data-fl-group]')->length)->toBe(0)
        ->and($document->querySelector('form [data-fl-search]'))->not->toBeNull()
        ->and($document->querySelector('form button[type="reset"]'))->toBeNull()
        ->and(texts($document, '[data-fl-empty] button'))->toBe(['Clear search']);
});

it('shows a filter with more choices than the checkbox limit as a dropdown', function (): void {
    // A checkbox limit of one
    config(['filtered-list.checkbox_max_choices' => 1]);
    $document = cardsDocument(renderCards());

    // Expect the format filter as a labelled dropdown
    expect($document->querySelector('[data-fl-group="1"] select'))->not->toBeNull()
        ->and(texts($document, '[data-fl-group="1"] option'))->toBe(['All', 'On campus', 'Online'])
        ->and($document->querySelector('[data-fl-group="2"] input[type="checkbox"]'))->not->toBeNull();
});

it('leaves out the form when filters are turned off or there is one item', function (): void {
    // Expect no form with filters off
    expect(renderCards(['show_filters' => false]))->not->toContain('data-fl-filters');

    // One named row, and the default noun
    serveEntries(['t1' => tableEntry('t1', [['Name'], ['Nursing']])]);
    $html = renderCards(['column_roles' => [], 'item_singular' => '', 'item_plural' => '']);
    expect($html)->not->toContain('data-fl-filters')
        ->and(texts(cardsDocument($html), '[data-fl-status]'))->toBe(['1 item']);
});

it('reads the table on every request, so a changed cell shows on the next render', function (): void {
    // Render, then change a cell of the table entry
    $entry = tableEntry('t1', sampleRows());
    serveEntries(['t1' => $entry]);
    expect(renderCards())->toContain('Become a nurse.');
    $rows = sampleRows();
    $rows[2][7] = 'Become a registered nurse.';
    $entry->set('table_data', array_map(static fn (array $cells): array => ['cells' => $cells], $rows));

    // Expect the new cell
    expect(renderCards())->toContain('Become a registered nurse.')->not->toContain('Become a nurse.');
});

it('renders cell markup as text', function (): void {
    // A name written as escaped markup, which the parser decodes, and a description holding a live tag
    $rows = sampleRows();
    $rows[1][0] = '&lt;script&gt;alert(1)&lt;/script&gt;';
    $rows[2][7] = '<img src=x onerror=alert(2)>Become a nurse.';
    /** @var list<list<string>> $rows */
    serveEntries(['t1' => tableEntry('t1', $rows)]);
    $html = renderCards();

    // Expect the decoded markup escaped, the live tag gone, and the block's own script the only one
    $scripts = cardsDocument($html)->querySelectorAll('script');
    expect($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>')
        ->not->toContain('<img')
        ->and(cardsDocument($html)->querySelectorAll('img')->length)->toBe(0)
        ->and($scripts->length)->toBe(1)
        ->and($scripts->item(0)?->getAttribute('src'))->toBe(ServiceProvider::scriptUrl());
});

it('matches the page the accessibility check reads', function (string $style): void {
    // Start the block count where a new request starts it, so the blocks are numbered from one
    $rendered = new ReflectionProperty(FilteredList::class, 'rendered');
    $rendered->setValue(null, $rendered->getDefaultValue());

    // Render a block with checkbox filters, then one whose filters are dropdowns, both in the style
    $checkboxes = renderCards(['display_style' => $style]);
    config(['filtered-list.checkbox_max_choices' => 1]);
    $dropdowns = renderCards(['id' => 'def', 'block_heading' => 'Programs by College', 'display_style' => $style]);

    // Wrap both in the page the Vitest accessibility check loads
    $page = "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n<title>Filtered List accessibility check</title>\n</head>\n<body>\n<main>\n"
        .trim($checkboxes)."\n".trim($dropdowns)."\n</main>\n</body>\n</html>\n";
    $path = __DIR__.'/../Fixtures/a11y/'.$style.'.html';

    // Rewrite the saved page only when asked to, so a run never changes it unseen
    if (getenv('A11Y_FIXTURE_WRITE') === '1') {
        file_put_contents($path, $page);
    }

    // Expect the saved page to be what the block renders now
    expect(is_file($path))->toBeTrue("tests/Fixtures/a11y/{$style}.html is missing: run this test with A11Y_FIXTURE_WRITE=1.")
        ->and(str_replace("\r\n", "\n", (string) file_get_contents($path)))
        ->toBe($page, "tests/Fixtures/a11y/{$style}.html is stale: run this test with A11Y_FIXTURE_WRITE=1 and commit the result.");
})->with(['cards', 'list', 'table']);
