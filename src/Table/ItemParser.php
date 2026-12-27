<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\FilteredList\Table;

/**
 * Turns a table field's rows into columns with roles, and Item objects.
 *
 * Ported from the WordPress Filtered List plugin's `includes/ItemParser.php`. Pure
 * PHP with no framework calls, so the Unit suite covers it whole. The source is
 * an entry's table field: a list of rows, each with a `cells` list, whose first
 * row is the header. Every column gets a role: the role an editor chose for it,
 * or a default worked out from its header text and its values. So a table laid
 * out like the Excel template works with no setup, and a table laid out any
 * other way still shows all of its columns.
 *
 * Headers and values are read as plain text, with tags stripped and entities
 * decoded, and a hyperlinked URL cell gives up its href.
 */
final readonly class ItemParser
{
    /**
     * Create a parser with the limits and yes/no spellings the defaults read.
     *
     * @param  int  $filterMaxLength  A column holding a value this long or longer is not a filter by default.
     * @param  int  $filterMaxChoices  A column with more distinct values than this is not a filter by default.
     * @param  list<string>  $yesValues  Cell values that mean yes, compared without regard to case.
     * @param  list<string>  $noValues  Cell values that mean no, compared without regard to case.
     */
    public function __construct(
        public int $filterMaxLength = 40,
        public int $filterMaxChoices = 12,
        array $yesValues = ['yes', 'y', 'x', 'true', '1'],
        array $noValues = ['no', 'n', 'false', '0'],
    ) {
        // Hold the spellings lowercased, the form cells are compared in
        $this->yesValues = array_map(mb_strtolower(...), $yesValues);
        $this->noValues = array_map(mb_strtolower(...), $noValues);
    }

    /**
     * Cell values, lowercased, that mean yes.
     *
     * @var list<string>
     */
    public array $yesValues;

    /**
     * Cell values, lowercased, that mean no.
     *
     * @var list<string>
     */
    public array $noValues;

    /**
     * Create a parser from the add-on's `filtered-list` config array.
     *
     * A key that is missing or of the wrong type keeps the parser's default.
     *
     * @param  array<array-key, mixed>  $config  The config values.
     * @return self The parser.
     */
    public static function fromConfig(array $config): self
    {
        // Start from the defaults, so a bad value falls back to one
        $defaults = new self;

        return new self(
            filterMaxLength: is_int($config['filter_max_length'] ?? null) ? $config['filter_max_length'] : $defaults->filterMaxLength,
            filterMaxChoices: is_int($config['filter_max_choices'] ?? null) ? $config['filter_max_choices'] : $defaults->filterMaxChoices,
            yesValues: self::spellings($config['yes_values'] ?? null) ?? $defaults->yesValues,
            noValues: self::spellings($config['no_values'] ?? null) ?? $defaults->noValues,
        );
    }

    /**
     * Header spellings with a fixed default role, already normalized (lowercase letters and digits only).
     *
     * They are the Excel template's columns and the spellings people commonly use for them.
     *
     * @return array<string, list<string>> The spellings, keyed by role.
     */
    public static function headers(): array
    {
        return [
            Column::NAME => ['name', 'title', 'programname', 'program'],
            Column::SUBTITLE => ['subtitle', 'credential', 'degree', 'degreetype', 'abbreviation'],
            Column::GROUP => ['group', 'category', 'college', 'school'],
            Column::SUBGROUP => ['subgroup', 'subcategory', 'department', 'dept'],
            Column::FILTER => ['programlevel', 'level', 'levels', 'programtype', 'type', 'format'],
            Column::FACT => ['location', 'locations', 'campuslocation'],
            Column::OPTION => ['oncampus', 'online', 'hybrid', 'inperson'],
            Column::DESCRIPTION => ['description', 'summary'],
            Column::URL => ['pageurl', 'page', 'url', 'link', 'programpageurl', 'programpage', 'programurl'],
            Column::KEYWORDS => ['searchkeywords', 'keywords', 'tags'],
        ];
    }

    /**
     * Read the columns and items out of a table field's rows.
     *
     * @param  array<array-key, mixed>  $rows  The table field's value: rows, each `['cells' => list<string>]`, header first.
     * @param  array<array-key, mixed>  $roles  Roles an editor chose, keyed by column key. Unknown keys and roles are ignored.
     * @return array{items: list<Item>, columns: list<Column>, missing: list<string>} The items in natural alphabetical order, every column with its role, and the required roles no column holds.
     */
    public function parse(array $rows, array $roles = []): array
    {
        // Read each row's cells; the first row is the header
        $cells = array_map(self::cells(...), array_values($rows));

        if ($cells === []) {
            return ['items' => [], 'columns' => [], 'missing' => [Column::NAME]];
        }

        $body = array_slice($cells, 1);
        $columns = $this->columns($cells[0], $body, $roles);

        // Find the column holding each single role, which columns() leaves with one column at most
        $byRole = [];

        foreach ($columns as $column) {
            $byRole[$column->role] = $column;
        }

        if (! isset($byRole[Column::NAME])) {
            return ['items' => [], 'columns' => $columns, 'missing' => [Column::NAME]];
        }

        // Build an item from each row with a name
        $items = [];

        foreach ($body as $row) {
            $item = $this->item($row, $columns, $byRole);

            if ($item instanceof Item) {
                $items[] = $item;
            }
        }

        // Sort the way a person reads a list: "Item 2" before "Item 10"
        usort($items, static fn (Item $a, Item $b): int => strnatcasecmp($a->displayName(), $b->displayName()));

        return ['items' => $items, 'columns' => $columns, 'missing' => []];
    }

    /**
     * Normalize a header cell for matching: tags and entities gone, lowercase letters and digits only.
     *
     * @param  string  $header  The header cell.
     * @return string The normalized header, empty when it holds no letter or digit.
     */
    public static function normalizeHeader(string $header): string
    {
        // preg_replace() returns null only on a pattern error, and this pattern is fixed, so the cast is for the type alone
        // @pest-mutate-ignore: RemoveStringCast
        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower(self::plain($header)));
    }

    /**
     * The role a column gets when no editor has chosen one.
     *
     * A header the template uses keeps its meaning. Otherwise the values decide:
     * a column of only yes/no values is a yes/no option; a column whose values are
     * short, hold no digits and repeat (some value appears twice), with no more
     * distinct values than the limit, is a filter; anything else is shown on the card.
     *
     * @param  string  $key  The column's normalized header.
     * @param  list<string>  $cells  The column's plain-text cells, one per row.
     * @return string The role.
     */
    public function defaultRole(string $key, array $cells): string
    {
        // A known header spelling decides
        foreach (self::headers() as $role => $spellings) {
            if (in_array($key, $spellings, true)) {
                return $role;
            }
        }

        // An empty column is a fact
        $filled = array_filter($cells, static fn (string $cell): bool => $cell !== '');

        if ($filled === []) {
            return Column::FACT;
        }

        // Only yes and no values make an option
        if (array_diff(array_map(mb_strtolower(...), $filled), [...$this->yesValues, ...$this->noValues]) === []) {
            return Column::OPTION;
        }

        // Short, digit-free values that repeat, and not too many of them, make a filter
        $values = array_merge(...array_map(self::split(...), $filled));
        $distinct = array_unique($values);

        foreach ($distinct as $value) {
            if (mb_strlen($value) >= $this->filterMaxLength || preg_match('/\d/', $value) === 1) {
                return Column::FACT;
            }
        }

        return count($distinct) <= $this->filterMaxChoices && count($distinct) < count($values) ? Column::FILTER : Column::FACT;
    }

    /**
     * Every column with its key, label and role.
     *
     * Keys are unique: a repeated header gets "-2", "-3" after the first. A header
     * with no letter or digit gets the key "column-N", and a blank one the label
     * "Column N". A repeated header of a single role suggests that role again, so
     * the second column is shown as a fact; a repeated header of any other role is
     * judged by the column's values.
     *
     * A role only one column may hold goes to the first column an editor gave it,
     * else to the first column whose header or values suggest it. Any other column
     * with that role is shown as a fact.
     *
     * @param  list<string>  $header  The header row's cells.
     * @param  list<list<string>>  $body  The other rows' cells.
     * @param  array<array-key, mixed>  $roles  Roles an editor chose, keyed by column key.
     * @return list<Column> The columns, in table order.
     */
    private function columns(array $header, array $body, array $roles): array
    {
        $found = [];
        $seenKeys = [];
        $holders = [];

        foreach ($header as $index => $text) {
            // Derive the label and a unique key from the header
            $label = self::plain($text);
            $base = self::normalizeHeader($label);

            if ($base === '') {
                $base = 'column-'.($index + 1);
            }

            if ($label === '') {
                $label = 'Column '.($index + 1);
            }

            $seenKeys[$base] = ($seenKeys[$base] ?? 0) + 1;
            $key = $seenKeys[$base] === 1 ? $base : $base.'-'.$seenKeys[$base];

            // Take the editor's choice when it names a real role, and work out the suggestion
            $chosen = $roles[$key] ?? null;
            $chosen = is_string($chosen) && in_array($chosen, Column::roles(), true) ? $chosen : null;
            // A repeated header naming a single role suggests that role again, so the second is shown as a fact; any other is judged by its values
            $lookup = in_array($this->defaultRole($base, []), Column::singleRoles(), true) ? $base : $key;
            $suggested = $this->defaultRole($lookup, array_map(static fn (array $row): string => self::plain($row[$index] ?? ''), $body));

            // An editor's choice claims its role now, before any suggested role can
            if ($chosen !== null) {
                $holders[$chosen] ??= $index;
            }

            $found[] = ['key' => $key, 'label' => $label, 'index' => $index, 'role' => $chosen ?? $suggested, 'suggested' => $suggested];
        }

        // Give each single role to its first holder, and show any other claimant as a fact
        $columns = [];

        foreach ($found as $column) {
            $holders[$column['role']] ??= $column['index'];
            $demoted = in_array($column['role'], Column::singleRoles(), true) && $holders[$column['role']] !== $column['index'];

            $columns[] = new Column($column['key'], $column['label'], $column['index'], $demoted ? Column::FACT : $column['role'], $column['suggested']);
        }

        return $columns;
    }

    /**
     * Build the item for one row, or none when its name is empty.
     *
     * @param  list<string>  $row  The row's cells.
     * @param  list<Column>  $columns  The table's columns.
     * @param  array<string, Column>  $byRole  The first column holding each role.
     * @return Item|null The item, or null for a row with no name.
     */
    private function item(array $row, array $columns, array $byRole): ?Item
    {
        // Read the cell a single role's column holds in this row
        $cell = static fn (string $role): string => isset($byRole[$role]) ? ($row[$byRole[$role]->index] ?? '') : '';

        // Skip a row with no name
        $name = self::plain($cell(Column::NAME));

        if ($name === '') {
            return null;
        }

        // Collect the values of the filter and fact columns, and the yes options
        $values = [];
        $options = [];

        foreach ($columns as $column) {
            $text = self::plain($row[$column->index] ?? '');

            if ($text === '') {
                continue;
            }

            if ($column->role === Column::FILTER || $column->role === Column::FACT) {
                $values[$column->key] = self::split($text);
            } elseif ($column->role === Column::OPTION && in_array(mb_strtolower($text), $this->yesValues, true)) {
                $options[] = $column->label;
            }
        }

        return new Item(
            name: $name,
            subtitle: self::plain($cell(Column::SUBTITLE)),
            group: self::plain($cell(Column::GROUP)),
            subgroup: self::plain($cell(Column::SUBGROUP)),
            values: $values,
            options: $options,
            description: self::plain($cell(Column::DESCRIPTION)),
            url: self::url($cell(Column::URL)),
            keywords: self::plain($cell(Column::KEYWORDS)),
        );
    }

    /**
     * A row's cells as strings. A row that is not an array, or has no `cells` list, has none.
     *
     * @param  mixed  $row  One row of the table field.
     * @return list<string> The cells; a cell that is not a scalar reads as empty.
     */
    private static function cells(mixed $row): array
    {
        $cells = is_array($row) && is_array($row['cells'] ?? null) ? array_values($row['cells']) : [];

        return array_map(static fn (mixed $cell): string => is_scalar($cell) ? (string) $cell : '', $cells);
    }

    /**
     * A list of spellings from config, or null when the value is not a list of strings.
     *
     * @param  mixed  $value  The config value.
     * @return list<string>|null The spellings.
     */
    private static function spellings(mixed $value): ?array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return null;
        }

        $spellings = [];

        foreach ($value as $spelling) {
            if (! is_string($spelling)) {
                return null;
            }

            $spellings[] = $spelling;
        }

        return $spellings;
    }

    /**
     * Plain text: tags and comments stripped, entities decoded, whitespace collapsed.
     *
     * Only a real tag is stripped (a `<` and a letter or `/`, up to a `>`, including a
     * namespaced tag such as Word's `<o:p>`), so text an
     * editor typed such as "Ages <18" survives, which `strip_tags()` would cut off.
     *
     * @param  string  $value  The cell.
     * @return string The plain text.
     */
    private static function plain(string $value): string
    {
        // preg_replace() returns null only on a pattern error, and this pattern is fixed, so the cast is for the type alone
        // @pest-mutate-ignore: RemoveStringCast
        $stripped = (string) preg_replace('/<!--.*?-->|<\/?[a-z][a-z0-9:-]*(?:\s[^<>]*)?\/?>/is', '', $value);
        $text = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // preg_replace() returns null only on a pattern error, and this pattern is fixed, so the cast is for the type alone
        // @pest-mutate-ignore: RemoveStringCast
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Split a plain-text list cell on commas or semicolons, dropping empty and repeated items.
     *
     * The cell is already plain(): trimmed, with line breaks folded to spaces, so the
     * separator pattern's own whitespace is all the trimming the items need. The commas
     * inside a number such as 1,250,000 are part of it: the pattern's first half matches
     * such a number and skips it, so its commas are never separators.
     *
     * @param  string  $value  The plain-text cell.
     * @return list<string> The values.
     */
    private static function split(string $value): array
    {
        // preg_split() returns false only on a pattern error, and this pattern is fixed, so the cast is for the type alone
        // @pest-mutate-ignore: RemoveArrayCast
        $parts = (array) preg_split('/(?<!\d)\d{1,3}(?:,\d{3})+(?!\d)(*SKIP)(*FAIL)|\s*[,;]\s*/', $value);

        return array_values(array_unique(array_filter($parts, static fn (mixed $part): bool => is_string($part) && $part !== '')));
    }

    /**
     * The address in a URL cell: the href of a link, or the cell's text.
     * Only http(s) and site-relative addresses are kept.
     *
     * @param  string  $value  The cell.
     * @return string The address, or empty.
     */
    private static function url(string $value): string
    {
        // Prefer a link's href, quoted or not, over its text
        if (preg_match('/<a\s(?:[^>]*?\s)?href\s*=\s*(?:(["\'])(.*?)\1|([^\s"\'>]+))/is', $value, $match) === 1) {
            $value = $match[3] ?? $match[2];
        }

        // Keep only an http(s) or site-relative address; a second slash or a backslash
        // after the first would send a browser to another host
        $url = self::plain($value);

        return preg_match('#^(https?://|/(?![/\\\\]))#i', $url) === 1 ? $url : '';
    }
}

// The normalized header spellings: column names from the Excel template with case, spaces and punctuation removed.
// cspell:ignore programname degreetype programlevel programtype oncampus inperson campuslocation programpageurl programpage programurl searchkeywords pageurl subcategory
