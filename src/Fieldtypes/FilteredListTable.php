<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Fieldtypes;

use Statamic\Fieldtypes\Entries;
use UAMSWeb\Aether\FilteredList\ServiceProvider;

/**
 * The Filtered List block's table: an entries field limited to the collection the
 * `filtered-list.source_collection` config names.
 *
 * A fieldset is a static file and cannot read config, so the block's table field
 * uses this fieldtype in place of `entries`, and the field's own `collections`
 * setting is ignored. Statamic finds the class under the add-on's `Fieldtypes`
 * namespace by itself. It is left out of the blueprint builder's fieldtype picker,
 * because it exists only for the block.
 */
class FilteredListTable extends Entries
{
    /**
     * The handle a fieldset names the fieldtype by.
     *
     * @var string
     */
    protected static $handle = 'filtered_list_table';

    /**
     * Whether the blueprint builder offers the fieldtype: never, since it exists only
     * for the block. A method rather than the `$selectable` property, so the line runs
     * and coverage can tie it to its test.
     */
    #[\Override]
    public function selectable(): bool
    {
        return false;
    }

    /**
     * The collection the config names, as the one collection the field reads.
     *
     * @return list<string> The collection handle.
     */
    #[\Override]
    protected function getConfiguredCollections()
    {
        return [ServiceProvider::sourceCollection()];
    }
}
