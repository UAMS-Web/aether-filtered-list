<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Table;

/**
 * One item: a row of a table.
 *
 * Ported from the WordPress Filtered List plugin's `includes/Item.php`.
 */
final readonly class Item
{
    /**
     * Create an item.
     *
     * @param  string  $name  The item's name.
     * @param  string  $subtitle  The subtitle shown after the name, or empty.
     * @param  string  $group  The group, or empty.
     * @param  string  $subgroup  The subgroup, or empty.
     * @param  array<string, list<string>>  $values  The item's values in each filter and fact column, keyed by column key. A column with no value for this item is absent.
     * @param  list<string>  $options  The labels of the yes/no columns this item has a yes in, in column order.
     * @param  string  $description  The description, or empty.
     * @param  string  $url  The page address, or empty.
     * @param  string  $keywords  Extra search words, or empty.
     */
    public function __construct(
        public string $name,
        public string $subtitle = '',
        public string $group = '',
        public string $subgroup = '',
        public array $values = [],
        public array $options = [],
        public string $description = '',
        public string $url = '',
        public string $keywords = '',
    ) {}

    /**
     * The name as cards and the details window show it: "Nursing (BSN)".
     *
     * @return string The name, with the subtitle in parentheses when there is one.
     */
    public function displayName(): string
    {
        return $this->subtitle === '' ? $this->name : $this->name.' ('.$this->subtitle.')';
    }

    /**
     * The item's values in one column, or none.
     *
     * @param  string  $key  The column key.
     * @return list<string> The values.
     */
    public function valuesFor(string $key): array
    {
        return $this->values[$key] ?? [];
    }

    /**
     * Everything the search box matches against, lowercased, one space between fields.
     *
     * Each field is already trimmed plain text (ItemParser), so joining the
     * non-empty ones with single spaces leaves no doubled or edge whitespace.
     *
     * @return string The display name, group, subgroup, keywords, values and options.
     */
    public function searchText(): string
    {
        // Gather the fields in display order
        $parts = [$this->displayName(), $this->group, $this->subgroup, $this->keywords];

        foreach ($this->values as $values) {
            $parts[] = implode(' ', $values);
        }

        $parts[] = implode(' ', $this->options);

        // Join the non-empty ones, lowercased
        return mb_strtolower(implode(' ', array_filter($parts, static fn (string $part): bool => $part !== '')));
    }
}
