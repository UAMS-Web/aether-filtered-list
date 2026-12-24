<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Display;

use UAMSWeb\Aether\FilteredList\Table\Column;
use UAMSWeb\Aether\FilteredList\Table\Item;

/**
 * What the display styles show, worked out from a parsed table: the filter groups, each card's facts,
 * the compact list's summary line, the table's columns and cells, and the attributes the search and
 * filter script reads.
 *
 * Ported from the WordPress Filtered List plugin's `includes/Block.php` (`groups()`, `facts()`,
 * `summary()`, `table_headers()`, `table_cell()`, `item_attributes()` and their helpers). The
 * table's column keys carry a prefix the plugin's did not, so a filter column headed "Group" or
 * "Options" cannot take the cells of the group or options column.
 */
final class CardsView
{
    /**
     * The filter groups, in display order: the group dropdown first, then one group per filter
     * column in column order, then the yes/no options as one group where the first yes/no column
     * stands. Spellings that differ only in case are one choice, and a group with fewer than two
     * choices is left out.
     *
     * @param  list<Item>  $items  The items.
     * @param  list<Column>  $columns  The columns, with their roles.
     * @param  string  $optionsLabel  The legend of the yes/no options group.
     * @param  int  $maxCheckboxes  The most choices a filter shows as checkboxes before it becomes a dropdown.
     * @return list<FilterGroup> The groups.
     */
    public static function groups(array $items, array $columns, string $optionsLabel, int $maxCheckboxes): array
    {
        $groups = [];
        $optionsDone = false;

        foreach ($columns as $column) {
            if ($column->role === Column::GROUP) {
                // The group dropdown goes first, whichever column holds it
                array_unshift($groups, new FilterGroup('group', $column->label, true, FilterGroup::SOURCE_GROUP, '', self::groupNames($items)));
            } elseif ($column->role === Column::FILTER) {
                // A filter column offers every value an item holds in it
                $choices = [];

                foreach ($items as $item) {
                    array_push($choices, ...$item->valuesFor($column->key));
                }

                $choices = self::sortChoices(self::mergeSpellings($choices));
                $groups[] = new FilterGroup('f-'.$column->key, $column->label, count($choices) > $maxCheckboxes, FilterGroup::SOURCE_VALUES, $column->key, $choices);
            } elseif ($column->role === Column::OPTION && ! $optionsDone) {
                // The yes/no columns are one group, offering each column some item says yes in
                $optionsDone = true;
                $offered = array_merge([], ...array_map(static fn (Item $item): array => $item->options, $items));
                $choices = [];

                foreach ($columns as $option) {
                    if ($option->role === Column::OPTION && in_array($option->label, $offered, true)) {
                        $choices[] = $option->label;
                    }
                }

                $groups[] = new FilterGroup('options', $optionsLabel, false, FilterGroup::SOURCE_OPTIONS, '', self::mergeSpellings($choices));
            }
        }

        // Leave out a group nobody could narrow the list with
        return array_values(array_filter($groups, static fn (FilterGroup $group): bool => count($group->choices) > 1));
    }

    /**
     * The values an item has in one filter group.
     *
     * @param  Item  $item  The item.
     * @param  FilterGroup  $group  The group.
     * @return list<string> The item's choices in that group.
     */
    public static function itemChoices(Item $item, FilterGroup $group): array
    {
        return match ($group->source) {
            FilterGroup::SOURCE_GROUP => $item->group === '' ? [] : [$item->group],
            FilterGroup::SOURCE_OPTIONS => $item->options,
            default => $item->valuesFor($group->key),
        };
    }

    /**
     * What a card shows under the item's name, in column order: each filter and fact column the
     * item has a value in, and its yes/no options as one fact where the first yes/no column stands.
     *
     * @param  Item  $item  The item.
     * @param  list<Column>  $columns  The columns, with their roles.
     * @param  string  $optionsLabel  The label of the yes/no options fact.
     * @return list<array{label: string, values: list<string>}> The facts.
     */
    public static function facts(Item $item, array $columns, string $optionsLabel): array
    {
        $facts = [];
        $optionsDone = false;

        foreach ($columns as $column) {
            if (in_array($column->role, [Column::FILTER, Column::FACT], true) && $item->valuesFor($column->key) !== []) {
                $facts[] = ['label' => $column->label, 'values' => $item->valuesFor($column->key)];
            } elseif ($column->role === Column::OPTION && ! $optionsDone) {
                $optionsDone = true;

                if ($item->options !== []) {
                    $facts[] = ['label' => $optionsLabel, 'values' => $item->options];
                }
            }
        }

        return $facts;
    }

    /**
     * The one-line summary under an item in the compact list: its group, then each fact's values,
     * separated by vertical bars.
     *
     * @param  Item  $item  The item.
     * @param  list<Column>  $columns  The columns, with their roles.
     * @param  string  $optionsLabel  The label of the yes/no options fact.
     * @return string The summary, or empty when the item has neither.
     */
    public static function summary(Item $item, array $columns, string $optionsLabel): string
    {
        $parts = $item->group === '' ? [] : [$item->group];

        foreach (self::facts($item, $columns, $optionsLabel) as $fact) {
            $parts[] = implode(', ', $fact['values']);
        }

        return implode(' | ', $parts);
    }

    /**
     * The table's columns after the name, in column order: the group, the subgroup, each filter and
     * fact column, and the yes/no options as one column where the first yes/no column stands.
     *
     * @param  list<Column>  $columns  The columns, with their roles.
     * @param  string  $optionsLabel  The header of the yes/no options column.
     * @return list<array{key: string, label: string}> The columns, each keyed for tableCell().
     */
    public static function tableHeaders(array $columns, string $optionsLabel): array
    {
        $headers = [];
        $optionsDone = false;

        foreach ($columns as $column) {
            if (in_array($column->role, [Column::GROUP, Column::SUBGROUP], true)) {
                $headers[] = ['key' => 'role:'.$column->role, 'label' => $column->label];
            } elseif (in_array($column->role, [Column::FILTER, Column::FACT], true)) {
                $headers[] = ['key' => 'column:'.$column->key, 'label' => $column->label];
            } elseif ($column->role === Column::OPTION && ! $optionsDone) {
                $optionsDone = true;
                $headers[] = ['key' => 'role:'.Column::OPTION, 'label' => $optionsLabel];
            }
        }

        return $headers;
    }

    /**
     * An item's text in one of the table's columns.
     *
     * @param  Item  $item  The item.
     * @param  string  $key  A column's key from tableHeaders().
     * @return string The cell's text, or empty.
     */
    public static function tableCell(Item $item, string $key): string
    {
        return match ($key) {
            'role:'.Column::GROUP => $item->group,
            'role:'.Column::SUBGROUP => $item->subgroup,
            'role:'.Column::OPTION => implode(', ', $item->options),
            default => implode(', ', $item->valuesFor(substr($key, strlen('column:')))),
        };
    }

    /**
     * The attributes the search and filter script reads from a card: its search text, and its
     * values in each filter group, unescaped (the view escapes them).
     *
     * A value is written as the position of its choice in the group, which is the value the form
     * gives the choice's checkbox or option. A slug would not do: "A", "A+" and "A-" all become "a".
     *
     * @param  Item  $item  The item.
     * @param  list<FilterGroup>  $groups  The filter groups.
     * @return array<string, string> The attributes, by name.
     */
    public static function itemAttributes(Item $item, array $groups): array
    {
        $attributes = ['data-search' => $item->searchText()];

        foreach ($groups as $index => $group) {
            $chosen = array_map(mb_strtolower(...), self::itemChoices($item, $group));
            $positions = array_keys(array_intersect(array_map(mb_strtolower(...), $group->choices), $chosen));
            $attributes['data-fl-g-'.$index] = implode(' ', $positions);
        }

        return $attributes;
    }

    /**
     * The groups the items belong to, once each whatever their case, in natural alphabetical order.
     *
     * @param  list<Item>  $items  The items.
     * @return list<string> The group names.
     */
    public static function groupNames(array $items): array
    {
        $names = array_filter(array_map(static fn (Item $item): string => $item->group, $items), static fn (string $name): bool => $name !== '');

        return self::sortChoices(self::mergeSpellings($names));
    }

    /**
     * The distinct values, in the order they first appear. Spellings that differ only in case are
     * one value, in the spelling used most, or the first of those used equally.
     *
     * @param  array<array-key, string>  $values  The values.
     * @return list<string> The distinct values.
     */
    public static function mergeSpellings(array $values): array
    {
        $spellings = [];

        foreach ($values as $value) {
            $spellings[mb_strtolower($value)][] = $value;
        }

        return array_map(static function (array $same): string {
            $counts = array_count_values($same);

            // array_count_values() turns a numeric spelling into an integer key
            return (string) array_search(max($counts), $counts, true);
        }, array_values($spellings));
    }

    /**
     * Sort choices alphabetically, naturally and without regard to case: "Item 2" before "Item 10".
     *
     * @param  array<array-key, string>  $choices  The choices.
     * @return list<string> The sorted choices.
     */
    public static function sortChoices(array $choices): array
    {
        usort($choices, strnatcasecmp(...));

        return $choices;
    }
}
