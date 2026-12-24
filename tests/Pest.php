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

use Statamic\Entries\Entry as EntryObject;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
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
