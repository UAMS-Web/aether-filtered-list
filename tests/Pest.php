<?php

/**
 * Pest configuration for the add-on.
 *
 * Integration tests boot a minimal Statamic through Orchestra Testbench via
 * `Tests\TestCase`; Unit tests stay on PHPUnit's own base class and boot
 * nothing. Shared helpers and custom expectations go here when the suite
 * grows them.
 */

declare(strict_types=1);

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Statamic\Auth\File\User as StatamicUser;
use Statamic\Entries\Entry as EntryObject;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use UAMSWeb\Aether\FilteredList\Tests\TestCase;

pest()->extend(TestCase::class)->in('Integration');

/**
 * Serve entries from memory by id, and nothing else. A second call in one test replaces the
 * entries the first served.
 *
 * @param  array<string, EntryObject>  $entries  The entries, by id.
 */
function serveEntries(array $entries): void
{
    // Every expectation reads the latest entries, because Mockery answers from the first one set
    $GLOBALS['servedEntries'] = $entries;
    Entry::partialMock()->shouldReceive('find')->andReturnUsing(static function (mixed $id): ?EntryObject {
        $served = $GLOBALS['servedEntries'] ?? [];
        $entry = is_string($id) && is_array($served) ? $served[$id] ?? null : null;

        return $entry instanceof EntryObject ? $entry : null;
    });
}

/**
 * A table entry in the given collection, held in memory, holding the given rows.
 *
 * @param  list<list<string>>  $rows  The table's cells, header first.
 */
function tableEntry(string $id, array $rows, string $collection = 'tables', string $field = 'table_data'): EntryObject
{
    // Make the entry and its collection without saving either
    $entry = Entry::make();
    if (! $entry instanceof EntryObject) {
        throw new RuntimeException('Statamic made no entry object.');
    }

    $entry->id($id);
    $entry->collection(Collection::make($collection));
    $entry->data([$field => array_map(static fn (array $cells): array => ['cells' => $cells], $rows)]);

    return $entry;
}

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
    Auth::guard()->setUser($user);
}

// cspell:ignore programname eveningclasses parttime pageurl
