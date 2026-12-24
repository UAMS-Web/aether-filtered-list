<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Fieldtypes;

use Statamic\Fieldtypes\Select;
use UAMSWeb\Aether\FilteredList\Display\StyleRegistry;

/**
 * The Filtered List block's display style: a select whose options are the styles on the
 * add-on's `StyleRegistry`.
 *
 * A fieldset is a static file and cannot list styles another add-on registers, so the block's
 * Display Style field uses this fieldtype in place of `select`, and the field's own `options`
 * setting is ignored. Statamic finds the class under the add-on's `Fieldtypes` namespace by
 * itself. It is left out of the blueprint builder's fieldtype picker, because it exists only for
 * the block.
 */
class FilteredListStyle extends Select
{
    /**
     * The handle a fieldset names the fieldtype by.
     *
     * @var string
     */
    protected static $handle = 'filtered_list_style';

    /**
     * The Control Panel component that draws the field: Statamic's own select, which reads its
     * options from what `preload()` gives it.
     *
     * @var string
     */
    protected $component = 'select';

    /**
     * Whether the blueprint builder offers the fieldtype: never, since it exists only for the
     * block.
     */
    #[\Override]
    public function selectable(): bool
    {
        return false;
    }

    /**
     * The registered styles, as the select's options.
     *
     * @return list<array{value: string, label: string}> Each style's slug and label, in registration order.
     */
    #[\Override]
    protected function getOptions(): array
    {
        $options = [];

        foreach (app(StyleRegistry::class)->options() as $slug => $label) {
            $options[] = ['value' => $slug, 'label' => $label];
        }

        return $options;
    }
}
