<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Display;

/**
 * One filter in the block's filter form: the group dropdown, a filter column, or the yes/no options.
 *
 * Ported from the group arrays of the WordPress Filtered List plugin's `includes/Block.php`.
 */
final readonly class FilterGroup
{
    /**
     * The group dropdown, read from each item's group.
     */
    public const string SOURCE_GROUP = 'group';

    /**
     * A filter column, read from each item's values in that column.
     */
    public const string SOURCE_VALUES = 'values';

    /**
     * The yes/no options, read from each item's options.
     */
    public const string SOURCE_OPTIONS = 'options';

    /**
     * Create a filter group.
     *
     * @param  string  $id  The group's id, unique in the block: `group`, `f-<column key>` or `options`.
     * @param  string  $label  The label or legend.
     * @param  bool  $dropdown  Whether the group is a dropdown rather than a list of checkboxes.
     * @param  string  $source  Where an item's choices come from: one of the `SOURCE_` constants.
     * @param  string  $key  The column key, for a filter column; empty otherwise.
     * @param  list<string>  $choices  The choices, in display order.
     */
    public function __construct(
        public string $id,
        public string $label,
        public bool $dropdown,
        public string $source,
        public string $key,
        public array $choices,
    ) {}
}
