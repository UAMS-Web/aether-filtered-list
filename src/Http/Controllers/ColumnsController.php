<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Statamic\Entries\Entry;
use Statamic\Facades\Entry as Entries;
use Statamic\Http\Controllers\CP\CpController;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\FilteredList\Table\Column;
use UAMSWeb\Aether\FilteredList\Table\ItemParser;

/**
 * Returns a table entry's columns and the role the parser gives each by default.
 *
 * The column roles field calls it when an editor picks a table, before the entry
 * is saved. It answers 404 for an entry that does not exist or is not in the
 * configured source collection, and 403 to a user who cannot edit the entry.
 */
final class ColumnsController extends CpController
{
    /**
     * List the columns of a table entry.
     *
     * @param  string  $table  The table entry's id. The parameter is not named `entry`, which Statamic's
     *                         Control Panel routes bind to an entry object, so an unknown id can be answered 404 here.
     * @return JsonResponse The columns, each `{key, label, role}`, and the required roles no column holds.
     */
    public function __invoke(string $table): JsonResponse
    {
        // Find the entry among the tables the block can show
        $entry = Entries::find($table);
        if (! $entry instanceof Entry || $entry->collectionHandle() !== ServiceProvider::sourceCollection()) {
            abort(404);
        }

        // Only a user who can edit the table reads its columns
        $this->authorize('edit', $entry);

        // Parse the table with no editor choices, so each column carries its default role
        $config = config(ServiceProvider::CONFIG_KEY);
        $config = is_array($config) ? $config : [];

        $field = is_string($config['table_field'] ?? null) ? $config['table_field'] : 'table_data';
        $rows = $entry->get($field);
        $parsed = ItemParser::fromConfig($config)->parse(is_array($rows) ? $rows : []);

        return response()->json([
            'columns' => array_map(static fn (Column $column): array => [
                'key' => $column->key,
                'label' => $column->label,
                'role' => $column->role,
            ], $parsed['columns']),
            'missing' => $parsed['missing'],
        ]);
    }
}
