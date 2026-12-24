<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Table;

/**
 * One column of a table, with the role it plays in the block.
 *
 * Ported from the WordPress Filtered List plugin's `includes/Column.php`, without
 * the TablePress-only roles.
 */
final readonly class Column
{
    /**
     * The item's name. A table needs one column with this role.
     */
    public const string NAME = 'name';

    /**
     * A short subtitle, shown after the name: "Nursing (BSN)".
     */
    public const string SUBTITLE = 'subtitle';

    /**
     * The group: shown under the name and offered as a dropdown filter.
     */
    public const string GROUP = 'group';

    /**
     * The subgroup, shown after the group.
     */
    public const string SUBGROUP = 'subgroup';

    /**
     * A filter group built from the column's values, which the card also shows.
     */
    public const string FILTER = 'filter';

    /**
     * A fact the card shows, with no filter.
     */
    public const string FACT = 'fact';

    /**
     * A yes/no column: each one is an option in a single shared filter group.
     */
    public const string OPTION = 'option';

    /**
     * The description in the details window.
     */
    public const string DESCRIPTION = 'description';

    /**
     * The address of the item's page.
     */
    public const string URL = 'url';

    /**
     * Extra words the search box matches; never shown.
     */
    public const string KEYWORDS = 'keywords';

    /**
     * Not read.
     */
    public const string HIDDEN = 'hidden';

    /**
     * Create a column.
     *
     * @param  string  $key  The normalized header, unique within the table: the key a role override is saved under.
     * @param  string  $label  The header as plain text, used as the filter legend and the fact's term.
     * @param  int  $index  The column's position in the table.
     * @param  string  $role  One of roles().
     * @param  string  $suggested  The role the header and values suggest, before an editor's choice or another column's claim on it.
     */
    public function __construct(
        public string $key,
        public string $label,
        public int $index,
        public string $role,
        public string $suggested,
    ) {}

    /**
     * Every role, in the order the editor lists them.
     *
     * @return list<string> The role handles.
     */
    public static function roles(): array
    {
        return [self::NAME, self::SUBTITLE, self::GROUP, self::SUBGROUP, self::FILTER, self::FACT, self::OPTION, self::DESCRIPTION, self::URL, self::KEYWORDS, self::HIDDEN];
    }

    /**
     * Every role with the label the editor sees, in the order roles() lists them.
     *
     * @return array<string, string> The labels, keyed by role handle.
     */
    public static function labels(): array
    {
        return [
            self::NAME => 'Name',
            self::SUBTITLE => 'Subtitle',
            self::GROUP => 'Group',
            self::SUBGROUP => 'Subgroup',
            self::FILTER => 'Filter',
            self::FACT => 'Fact',
            self::OPTION => 'Yes/no option',
            self::DESCRIPTION => 'Description',
            self::URL => 'Page link',
            self::KEYWORDS => 'Search keywords',
            self::HIDDEN => 'Do not use',
        ];
    }

    /**
     * The roles one column at most can hold. A second column given one of these is shown as a fact instead.
     *
     * @return list<string> The role handles.
     */
    public static function singleRoles(): array
    {
        return [self::NAME, self::SUBTITLE, self::GROUP, self::SUBGROUP, self::DESCRIPTION, self::URL, self::KEYWORDS];
    }
}
