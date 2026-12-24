<?php

declare(strict_types=1);

use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Statamic\Auth\File\User as StatamicUser;
use Statamic\Facades\User;
use Statamic\Fields\Value;
use UAMSWeb\Aether\FilteredList\Display\StyleRegistry;
use UAMSWeb\Aether\FilteredList\Fieldtypes\FilteredListStyle;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\FilteredList\Tags\FilteredList;

/**
 * The Filtered List block's cards style, rendered through the block's view and the page builder's
 * wrappers as a page renders it.
 *
 * Tables are entries held in memory and found through a partial mock of the Entry facade, so
 * nothing is written to the Stache and the tests stay safe to run in parallel.
 *
 * @command  vendor/bin/pest tests/Integration/CardsStyleTest.php
 */

/**
 * The sample table: three programs, a row with no name, and a column for each role.
 *
 * @return list<list<string>> The cells, header first.
 */
function sampleRows(): array
{
    return [
        ['Program Name', 'Credential', 'College', 'Format', 'Length', 'Evening Classes', 'Part Time', 'Description', 'Page URL'],
        ['Pharmacy', 'PharmD', 'College of Pharmacy', 'On campus', '4 years', 'no', 'yes', 'Prepare to practice pharmacy.', 'https://example.edu/pharmacy'],
        ['Nursing', 'BSN', 'College of Nursing', 'On campus, Online', '4 years', 'yes', 'yes', 'Become a nurse.', '/nursing'],
        ['', 'MS', 'College of Nursing', 'Online', '2 years', 'no', 'no', 'A row with no name.', '/none'],
        ['Medicine', 'MD', 'College of Medicine', 'On campus', '4 years', 'no', 'no', '', ''],
    ];
}

/**
 * The roles the sample table's columns take.
 *
 * @return array<string, string> The roles, by column key.
 */
function sampleRoles(): array
{
    return [
        'programname' => 'name',
        'credential' => 'subtitle',
        'college' => 'group',
        'format' => 'filter',
        'length' => 'fact',
        'eveningclasses' => 'option',
        'parttime' => 'option',
        'description' => 'description',
        'pageurl' => 'url',
    ];
}

/**
 * Render the block as a page builder set renders it.
 *
 * @param  array<array-key, mixed>  $values  The block's values, by handle, merged over a valid block on the sample table.
 * @return string The rendered HTML.
 */
function renderCards(array $values = []): string
{
    $values = [
        'id' => 'abc',
        'table' => ['t1'],
        'column_roles' => sampleRoles(),
        'block_heading' => 'Degree Programs',
        'item_singular' => 'program',
        'item_plural' => 'programs',
        'background_color' => 'bg-white',
        ...array_filter($values, is_string(...), ARRAY_FILTER_USE_KEY),
    ];

    /** @var view-string $view */
    $view = 'page_builder._uamsweb_block_filtered_list';

    return View::make($view, [...$values, 'block' => $values])->render();
}

/**
 * Parse rendered HTML into a document to query.
 */
function cardsDocument(string $html): HTMLDocument
{
    return HTMLDocument::createFromString('<!DOCTYPE html><html lang="en"><body>'.$html.'</body></html>', LIBXML_NOERROR);
}

/**
 * The text of each element a selector matches, with whitespace collapsed.
 *
 * @return list<string> The texts.
 */
function texts(HTMLDocument $document, string $selector): array
{
    $texts = [];
    foreach ($document->querySelectorAll($selector) as $element) {
        $texts[] = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $element->textContent ?? ''));
    }

    return $texts;
}

/**
 * Sign in a user, who can use the Control Panel when $editor is true.
 */
function signIn(bool $editor): void
{
    $user = User::make();
    if (! $user instanceof StatamicUser) {
        throw new RuntimeException('Statamic made no user object.');
    }

    $user->id('someone');
    $user->email('someone@example.com');
    // Every gate check reads the latest answer, because the first gate to answer wins
    $GLOBALS['cardsEditor'] = $editor;
    Gate::before(static fn (mixed $who, string $ability): ?bool => $ability === 'access cp' ? $GLOBALS['cardsEditor'] : null);
    test()->actingAs($user);
}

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

// cspell:ignore programname eveningclasses parttime pageurl
