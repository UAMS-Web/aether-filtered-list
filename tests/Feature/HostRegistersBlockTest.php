<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Tests\Feature;

use Statamic\Facades\Fieldset;
use Statamic\Fields\Field;
use Tests\TestCase;
use UAMSWeb\Aether\FilteredList\Fieldtypes\FilteredListTable;
use UAMSWeb\Aether\FilteredList\ServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * Host-bound test: in a real Statamic host, beside every other add-on that
 * registers blocks, the page builder offers the Filtered List block once and
 * serves its fieldset under this add-on's namespace.
 *
 * This class extends the HOST application's `Tests\TestCase`, which does not
 * exist in this package, so it cannot run in the standalone gate (`composer ci`
 * has no `Feature` suite and static analysis excludes this directory). It runs
 * from the root of the host described in `docs/DEVELOPMENT.md`, with the add-on
 * installed through a path repository.
 *
 * @command  php artisan test vendor/uams-web/aether-filtered-list/tests/Feature/HostRegistersBlockTest.php
 */
final class HostRegistersBlockTest extends TestCase
{
    /**
     * The page builder registry holds the block once.
     */
    public function test_the_block_is_registered_once(): void
    {
        // Count the block among every registered block handle
        $handles = $this->app->make(BlockRegistry::class)->handles(BlockRegistry::BLOCK);

        // Expect it once
        $this->assertSame(1, array_count_values($handles)[ServiceProvider::BLOCK] ?? 0);
    }

    /**
     * The page builder's picker lists the block once, importing this add-on's fieldset.
     */
    public function test_the_picker_lists_the_block_once(): void
    {
        // Read the picker's groups, as the Control Panel does
        $groups = new Field('page_builder', ['type' => 'aether_page_builder'])->fieldtype()->config('sets');
        $this->assertIsArray($groups);

        // Find every set with the block's handle, in any group
        $found = [];
        foreach ($groups as $group) {
            if (is_array($group) && is_array($group['sets'] ?? null) && isset($group['sets'][ServiceProvider::BLOCK])) {
                $found[] = $group['sets'][ServiceProvider::BLOCK];
            }
        }

        // Expect one, importing the namespaced fieldset
        $this->assertCount(1, $found);
        $this->assertSame([['import' => 'aether-filtered-list::uamsweb_block_filtered_list']], $found[0]['fields'] ?? null);
    }

    /**
     * The fieldset is served under this add-on's namespace, and its table field uses this add-on's fieldtype.
     */
    public function test_the_fieldset_is_served_under_the_namespace(): void
    {
        // Find the fieldset by its namespaced handle
        $fieldset = Fieldset::find('aether-filtered-list::uamsweb_block_filtered_list');

        // Expect it, with the table field on this add-on's fieldtype
        $this->assertNotNull($fieldset);
        $this->assertInstanceOf(FilteredListTable::class, $fieldset->field('table')?->fieldtype());
    }
}
