<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use Statamic\Auth\File\User as StatamicUser;
use Statamic\Entries\Entry as EntryObject;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use UAMSWeb\Aether\FilteredList\ServiceProvider;

/**
 * The Control Panel route the column roles field reads a table's columns from.
 *
 * Entries are made in memory and found through a partial mock of the Entry
 * facade, and the gate's answers are set per test, so nothing is written to the
 * Stache and the tests stay safe to run in parallel.
 *
 * @command  vendor/bin/pest tests/Integration/ColumnsRouteTest.php
 */

/**
 * Serve entries from memory by id, and nothing else.
 *
 * @param  array<string, EntryObject>  $entries  The entries, by id.
 */
function serveEntries(array $entries): void
{
    Entry::partialMock()->shouldReceive('find')->andReturnUsing(static fn (mixed $id): ?EntryObject => is_string($id) ? $entries[$id] ?? null : null);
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
 * Let the signed-in user into the Control Panel, and answer the `edit` check with $canEdit.
 *
 * @return ArrayObject<int, mixed> The arguments of each `edit` check, filled as the request runs.
 */
function allowControlPanel(bool $canEdit): ArrayObject
{
    $checks = new ArrayObject;
    Gate::before(static function (mixed $user, string $ability, array $arguments) use ($canEdit, $checks): ?bool {
        if ($ability === 'access cp') {
            return true;
        }
        if ($ability === 'edit') {
            $checks->append($arguments[0] ?? null);

            return $canEdit;
        }

        return null;
    });

    return $checks;
}

/**
 * The route's URL for an entry id.
 */
function columnsUrl(string $id): string
{
    $url = cp_route('filtered-list.columns', ['table' => $id]);
    if (! is_string($url)) {
        throw new RuntimeException('The columns route has no URL.');
    }

    return $url;
}

beforeEach(function (): void {
    // A signed-in Control Panel user who is not a super user
    $user = User::make();
    if (! $user instanceof StatamicUser) {
        throw new RuntimeException('Statamic made no user object.');
    }

    $user->id('editor');
    $user->email('editor@example.com');
    $this->actingAs($user);
});

it('lists the table columns with their suggested roles', function (): void {
    // A table laid out like the Excel template, a second column suggesting the name, and one no header names
    $table = tableEntry('t1', [
        ['Program Name', 'Title', 'College', 'Notes'],
        ['Nursing', 'Nursing (BSN)', 'College of Nursing', 'Accredited'],
    ]);
    serveEntries(['t1' => $table]);
    $checks = allowControlPanel(true);

    // Expect each column with its key, label and suggested role, the second name included, and the
    // edit check run on the entry
    $this->getJson(columnsUrl('t1'))
        ->assertOk()
        ->assertExactJson([
            'columns' => [
                ['key' => 'programname', 'label' => 'Program Name', 'suggested' => 'name'],
                ['key' => 'title', 'label' => 'Title', 'suggested' => 'name'],
                ['key' => 'college', 'label' => 'College', 'suggested' => 'group'],
                ['key' => 'notes', 'label' => 'Notes', 'suggested' => 'fact'],
            ],
        ]);
    expect($checks->getArrayCopy())->toBe([$table]);
});

it('lists no columns for a table with no rows, and a key for a header of digits alone', function (): void {
    // A table with no rows, and one whose header is a year
    serveEntries([
        'empty' => tableEntry('empty', []),
        'years' => tableEntry('years', [['Name', '2024'], ['Nursing', 'yes']]),
    ]);
    allowControlPanel(true);

    // Expect no columns, and the year's key as the parser normalizes it
    $this->getJson(columnsUrl('empty'))->assertOk()->assertExactJson(['columns' => []]);
    $this->getJson(columnsUrl('years'))->assertOk()->assertJsonPath('columns.1.key', '2024');
});

it('reads the table field and source collection the config names', function (): void {
    // A table in another collection, under another field handle
    $table = tableEntry('t2', [['Title'], ['Nursing']], 'program_tables', 'rows');
    serveEntries(['t2' => $table]);
    allowControlPanel(true);
    config()->set('filtered-list.source_collection', 'program_tables');
    config()->set('filtered-list.table_field', 'rows');

    // Expect the column read from that field
    $this->getJson(columnsUrl('t2'))->assertOk()->assertJsonPath('columns.0.key', 'title');
});

it('answers 404 for an unknown entry and for an entry outside the source collection', function (): void {
    // One entry in another collection
    serveEntries(['page' => tableEntry('page', [['Name'], ['Secret']], 'pages')]);
    $checks = allowControlPanel(true);

    // Expect both refused as not found, before any permission check
    $this->getJson(columnsUrl('missing'))->assertNotFound();
    $this->getJson(columnsUrl('page'))->assertNotFound();
    expect($checks->count())->toBe(0);
});

it('answers 403 to a user who cannot edit the table', function (): void {
    // A table, and a user the edit check refuses
    serveEntries(['t1' => tableEntry('t1', [['Name'], ['Nursing']])]);
    allowControlPanel(false);

    // Expect the request refused, with no columns in the reply
    $this->getJson(columnsUrl('t1'))
        ->assertForbidden()
        ->assertJsonMissingPath('columns');
});

it('serves the route under the Control Panel, and refuses a signed-out request', function (): void {
    // A table, and no signed-in user
    serveEntries(['t1' => tableEntry('t1', [['Name'], ['Nursing']])]);
    auth()->logout();

    // Expect the Control Panel's path, and the request refused before the controller reads anything
    expect(columnsUrl('t1'))->toEndWith('/cp/filtered-list/tables/t1/columns')
        ->and(ServiceProvider::sourceCollection())->toBe('tables');
    $this->getJson(columnsUrl('t1'))->assertUnauthorized()->assertJsonMissingPath('columns');
});

// cspell:ignore programname
