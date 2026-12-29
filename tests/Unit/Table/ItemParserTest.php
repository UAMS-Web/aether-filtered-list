<?php

declare(strict_types=1);

use UAMSWeb\Aether\FilteredList\Table\Column;
use UAMSWeb\Aether\FilteredList\Table\Item;
use UAMSWeb\Aether\FilteredList\Table\ItemParser;

/**
 * `ItemParser` turns a table field's rows into columns with roles and items.
 *
 * @command  vendor/bin/pest tests/Unit/Table/ItemParserTest.php
 */

/**
 * A table field's value, built from plain rows of cells.
 *
 * @param  list<list<string>>  $rows  The rows, header first.
 * @return list<array{cells: list<string>}> The table field's rows.
 */
function tableRows(array $rows): array
{
    return array_map(static fn (array $cells): array => ['cells' => $cells], $rows);
}

/**
 * The role of each column a parse returns, keyed by column key.
 *
 * @param  array{items: list<Item>, columns: list<Column>, missing: list<string>}  $result  The parse result.
 * @return array<string, string> The roles.
 */
function columnRoles(array $result): array
{
    return array_column(array_map(static fn (Column $column): array => ['key' => $column->key, 'role' => $column->role], $result['columns']), 'role', 'key');
}

/**
 * The display names of the items a parse returns, in order.
 *
 * @param  array{items: list<Item>, columns: list<Column>, missing: list<string>}  $result  The parse result.
 * @return list<string> The names.
 */
function itemNames(array $result): array
{
    return array_map(static fn (Item $item): string => $item->displayName(), $result['items']);
}

it('gives a known header spelling its role', function (string $role, string $spelling): void {
    // Expect the spelling to decide whatever the values are
    expect(new ItemParser()->defaultRole($spelling, ['123', '123']))->toBe($role);
})->with(function (): Generator {
    // Every spelling of every role the template knows
    foreach (ItemParser::headers() as $role => $spellings) {
        foreach ($spellings as $spelling) {
            yield $role.': '.$spelling => [$role, $spelling];
        }
    }
});

it('knows the template header spellings', function (): void {
    // Expect the spellings the WordPress plugin reads, keyed by role
    expect(ItemParser::headers())->toBe([
        'name' => ['name', 'title', 'programname', 'program'],
        'subtitle' => ['subtitle', 'credential', 'degree', 'degreetype', 'abbreviation'],
        'group' => ['group', 'category', 'college', 'school'],
        'subgroup' => ['subgroup', 'subcategory', 'department', 'dept'],
        'filter' => ['programlevel', 'level', 'levels', 'programtype', 'type', 'format'],
        'fact' => ['location', 'locations', 'campuslocation'],
        'option' => ['oncampus', 'online', 'hybrid', 'inperson'],
        'description' => ['description', 'summary'],
        'url' => ['pageurl', 'page', 'url', 'link', 'programpageurl', 'programpage', 'programurl'],
        'keywords' => ['searchkeywords', 'keywords', 'tags'],
    ]);
});

it('works out a role from the values when the header is unknown', function (array $cells, string $role): void {
    // Expect the values to decide
    expect(new ItemParser()->defaultRole('custom', array_values(array_filter($cells, is_string(...)))))->toBe($role);
})->with([
    'an empty column is a fact' => [['', ''], 'fact'],
    'no cells is a fact' => [[], 'fact'],
    'only yes and no values is an option' => [['Yes', 'no', '', 'X', 'TRUE', '1', 'n', 'false', '0', 'y'], 'option'],
    'a yes beside another word is not an option' => [['Yes', 'Maybe', 'Maybe'], 'filter'],
    'short repeating words are a filter' => [['Online', 'Online', 'On campus'], 'filter'],
    'values that never repeat are a fact' => [['Online', 'On campus'], 'fact'],
    'a value with a digit is a fact' => [['Level 1', 'Level 1'], 'fact'],
    'a repeat inside one cell does not count' => [['Online, Online'], 'fact'],
    'a repeat across split values counts' => [['Online; Hybrid', 'Hybrid'], 'filter'],
]);

it('offers a column as a filter only below the length limit of 40', function (): void {
    // Expect 39 characters to filter and 40 not to
    $parser = new ItemParser;

    expect($parser->defaultRole('custom', [str_repeat('a', 39), str_repeat('a', 39)]))->toBe('filter')
        ->and($parser->defaultRole('custom', [str_repeat('a', 40), str_repeat('a', 40)]))->toBe('fact')
        ->and($parser->defaultRole('custom', ['short', 'short', str_repeat('é', 40)]))->toBe('fact');
});

it('offers a column as a filter only up to the choice limit of 12', function (): void {
    // Build columns of 12 and 13 distinct letters, one repeated
    $twelve = [...range('a', 'l'), 'a'];
    $thirteen = [...range('a', 'm'), 'a'];
    $parser = new ItemParser;

    // Expect 12 to filter and 13 not to
    expect($parser->defaultRole('custom', $twelve))->toBe('filter')
        ->and($parser->defaultRole('custom', $thirteen))->toBe('fact');
});

it('reads its limits and yes and no spellings from the constructor', function (): void {
    // A parser with tighter limits and other spellings
    $parser = new ItemParser(filterMaxLength: 5, filterMaxChoices: 2, yesValues: ['oui'], noValues: ['non']);

    // Expect each setting to change the default
    expect($parser->defaultRole('custom', ['abcd', 'abcd']))->toBe('filter')
        ->and($parser->defaultRole('custom', ['abcde', 'abcde']))->toBe('fact')
        ->and($parser->defaultRole('custom', ['a', 'b', 'a']))->toBe('filter')
        ->and($parser->defaultRole('custom', ['a', 'b', 'c', 'a']))->toBe('fact')
        ->and($parser->defaultRole('custom', ['Oui', 'non']))->toBe('option')
        ->and(new ItemParser(yesValues: ['Oui'], noValues: ['NON'])->defaultRole('custom', ['oui', 'Non']))->toBe('option')
        ->and($parser->defaultRole('custom', ['yes', 'no', 'yes']))->toBe('filter');
});

it('builds a parser from the config array', function (): void {
    // Read every setting from config
    $parser = ItemParser::fromConfig([
        'filter_max_length' => 10,
        'filter_max_choices' => 3,
        'yes_values' => ['Oui', 'si'],
        'no_values' => ['NON'],
    ]);

    // Expect the values, with the spellings lowercased by the constructor
    expect($parser->filterMaxLength)->toBe(10)
        ->and($parser->filterMaxChoices)->toBe(3)
        ->and($parser->yesValues)->toBe(['oui', 'si'])
        ->and($parser->noValues)->toBe(['non']);
});

it('keeps a default for a config value that is missing or of the wrong type', function (array $config): void {
    // Build from a bad config
    $parser = ItemParser::fromConfig($config);

    // Expect the defaults the shipped config also holds
    expect($parser->filterMaxLength)->toBe(40)
        ->and($parser->filterMaxChoices)->toBe(12)
        ->and($parser->yesValues)->toBe(['yes', 'y', 'x', 'true', '1'])
        ->and($parser->noValues)->toBe(['no', 'n', 'false', '0']);
})->with([
    'empty' => [[]],
    'wrong types' => [['filter_max_length' => '40', 'filter_max_choices' => 12.5, 'yes_values' => 'yes', 'no_values' => null]],
    'a list holding a non-string' => [['yes_values' => ['yes', 1], 'no_values' => ['no', ['n']]]],
    'a keyed array' => [['yes_values' => ['a' => 'yes'], 'no_values' => [1 => 'no']]],
]);

it('matches the defaults of the shipped config', function (): void {
    // Read the shipped config
    /** @var array<string, mixed> $config */
    $config = require dirname(__DIR__, 3).'/config/filtered-list.php';

    // Expect a parser from it to equal the default parser
    expect(ItemParser::fromConfig($config))->toEqual(new ItemParser);
});

it('normalizes a header to lowercase letters and digits', function (string $header, string $normalized): void {
    // Expect tags, entities, case, spaces and punctuation gone
    expect(ItemParser::normalizeHeader($header))->toBe($normalized);
})->with([
    ['Program Name', 'programname'],
    ['<strong>Page&nbsp;URL</strong>', 'pageurl'],
    ['On-Campus?', 'oncampus'],
    ['Level 2', 'level2'],
    ['!!!', ''],
]);

it('returns no items and reports the name missing for an empty table', function (array $rows): void {
    // Expect no columns, no items, and the name role missing
    expect(new ItemParser()->parse($rows))->toBe(['items' => [], 'columns' => [], 'missing' => ['name']]);
})->with([
    'no rows' => [[]],
]);

it('returns no items and reports the name missing when no column is the name', function (): void {
    // A table whose columns all default to other roles
    $result = new ItemParser()->parse(tableRows([
        ['College', 'Online'],
        ['Nursing', 'Yes'],
    ]));

    // Expect the columns, no items and the name role missing
    expect($result['items'])->toBe([])
        ->and($result['missing'])->toBe(['name'])
        ->and(columnRoles($result))->toBe(['college' => 'group', 'online' => 'option']);
});

it('reads items, roles and values from a template-shaped table', function (): void {
    // A table laid out like the Excel template
    $result = new ItemParser()->parse(tableRows([
        ['Program Name', 'Credential', 'College', 'Department', 'Program Level', 'Location', 'Online', 'Description', 'Page URL', 'Search Keywords'],
        ['Nursing', 'BSN', 'Nursing', 'Undergraduate Nursing', 'Undergraduate', 'Little Rock; Texarkana', 'Yes', 'Care for patients.', 'https://example.edu/bsn', 'rn nurse'],
        ['Pharmacy', 'PharmD', 'Pharmacy', 'Pharmacy Practice', 'Professional', 'Little Rock', 'No', '', '', ''],
    ]));

    // Expect every column's role
    expect(columnRoles($result))->toBe([
        'programname' => 'name',
        'credential' => 'subtitle',
        'college' => 'group',
        'department' => 'subgroup',
        'programlevel' => 'filter',
        'location' => 'fact',
        'online' => 'option',
        'description' => 'description',
        'pageurl' => 'url',
        'searchkeywords' => 'keywords',
    ])->and($result['missing'])->toBe([]);

    // Expect the first item read in full
    expect($result['items'][0])->toEqual(new Item(
        name: 'Nursing',
        subtitle: 'BSN',
        group: 'Nursing',
        subgroup: 'Undergraduate Nursing',
        values: ['programlevel' => ['Undergraduate'], 'location' => ['Little Rock', 'Texarkana']],
        options: ['Online'],
        description: 'Care for patients.',
        url: 'https://example.edu/bsn',
        keywords: 'rn nurse',
    ));

    // Expect a No to give no option, and empty cells to give empty fields
    expect($result['items'][1]->options)->toBe([])
        ->and($result['items'][1]->description)->toBe('')
        ->and($result['items'][1]->url)->toBe('')
        ->and($result['items'][1]->keywords)->toBe('');
});

it('labels each column with its plain header, and records the role the header suggests', function (): void {
    // A table with a marked-up header and an override
    $result = new ItemParser()->parse(tableRows([
        ['<b>Name</b>', 'Type &amp; Level'],
        ['A', 'z'],
    ]), ['typelevel' => 'hidden']);

    // Expect the label, key, index, role and suggestion of each column
    expect($result['columns'])->toEqual([
        new Column('name', 'Name', 0, 'name', 'name'),
        new Column('typelevel', 'Type & Level', 1, 'hidden', 'fact'),
    ]);
});

it('gives repeated and blank headers unique keys', function (): void {
    // A table with a repeated and a blank header
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Notes', 'Notes', '', 'Notes'],
        ['A', '', '', '', ''],
    ]));

    // Expect suffixed keys and a numbered blank column
    expect(array_map(static fn (Column $column): array => [$column->key, $column->label], $result['columns']))->toBe([
        ['name', 'Name'],
        ['notes', 'Notes'],
        ['notes-2', 'Notes'],
        ['column-4', 'Column 4'],
        ['notes-3', 'Notes'],
    ]);
});

it('lets a role an editor chose win over the default', function (): void {
    // Override the name and turn a fact into a filter
    $result = new ItemParser()->parse(tableRows([
        ['Title', 'Label', 'Campus'],
        ['Old', 'Second', 'North'],
        ['Older', 'First', 'North'],
    ]), ['label' => 'name', 'campus' => 'filter']);

    // Expect the chosen name column to name the items, and the title column to become a fact
    expect(columnRoles($result))->toBe(['title' => 'fact', 'label' => 'name', 'campus' => 'filter'])
        ->and(itemNames($result))->toBe(['First', 'Second'])
        ->and($result['items'][0]->values)->toBe(['title' => ['Older'], 'campus' => ['North']]);
});

it('ignores a role for an unknown key and an unknown role', function (): void {
    // Override with a key no column has and a role that does not exist
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Campus'],
        ['A', 'North'],
    ]), ['nosuchcolumn' => 'name', 'campus' => 'headline', 'name' => 7]);

    // Expect the defaults to stand
    expect(columnRoles($result))->toBe(['name' => 'name', 'campus' => 'fact']);
});

it('gives a single role to the first column that suggests it and shows the rest as facts', function (string $role, string $first, string $second): void {
    // Two columns whose headers suggest the same single role
    $result = new ItemParser()->parse(tableRows([
        ['Name', $first, $second],
        ['A', 'one', 'two'],
    ]));

    // Expect the first to hold it and the second to be a fact
    expect(array_values(columnRoles($result)))->toBe(['name', $role, 'fact'])
        ->and($result['columns'][2]->suggested)->toBe($role);
})->with([
    'subtitle' => ['subtitle', 'Credential', 'Degree'],
    'group' => ['group', 'College', 'School'],
    'subgroup' => ['subgroup', 'Department', 'Dept'],
    'description' => ['description', 'Description', 'Summary'],
    'url' => ['url', 'URL', 'Link'],
    'keywords' => ['keywords', 'Keywords', 'Tags'],
]);

it('shows a repeated single-role header as a fact', function (): void {
    // Two columns headed College, whose values alone would make a filter
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'College', 'College'],
        ['A', 'Medicine', 'North'],
        ['B', 'Medicine', 'North'],
        ['C', 'Public Health', 'South'],
    ]));

    // Expect the second to suggest the group and be shown as a fact
    expect(columnRoles($result))->toBe(['name' => 'name', 'college' => 'group', 'college-2' => 'fact'])
        ->and($result['columns'][2]->suggested)->toBe('group');
});

it('judges a repeated header whose fixed role is not single-role by its values (#51)', function (string $header, string $key, string $role): void {
    // Two columns under one header, the second with values that alone make a filter
    $result = new ItemParser()->parse(tableRows([
        ['Name', $header, $header],
        ['A', 'x', 'North'],
        ['B', 'x', 'North'],
        ['C', 'x', 'South'],
    ]));

    // Expect the first to keep the header's role and the second to be a filter
    expect(columnRoles($result))->toBe(['name' => 'name', $key => $role, $key.'-2' => 'filter'])
        ->and($result['columns'][2]->suggested)->toBe('filter');
})->with([
    'a fact' => ['Location', 'location', 'fact'],
    'a filter' => ['Level', 'level', 'filter'],
    'a yes/no option' => ['Online', 'online', 'option'],
]);

it('strips a namespaced tag pasted from Word (#51)', function (): void {
    // Cells carrying Word's empty paragraph tags
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Ages'],
        ['Kept<o:p></o:p>', 'Ages <18<o:p></o:p>'],
    ]));

    // Expect the tags gone and the typed less-than sign kept
    expect(itemNames($result))->toBe(['Kept'])
        ->and($result['items'][0]->valuesFor('ages'))->toBe(['Ages <18']);
});

it('keeps the label of a header with no ASCII letter or digit', function (): void {
    // Headers that normalize to nothing
    $result = new ItemParser()->parse(tableRows([
        ['Name', '日本語', '#'],
        ['A', 'x', 'y'],
    ]));

    // Expect numbered keys and the headers as labels
    expect(array_map(static fn (Column $column): array => [$column->key, $column->label], $result['columns']))->toBe([
        ['name', 'Name'],
        ['column-2', '日本語'],
        ['column-3', '#'],
    ]);
});

it('gives the name to the first name column and shows a second as a fact', function (): void {
    // Two name columns
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Title'],
        ['A', 'B'],
    ]));

    // Expect the first to name the item
    expect(columnRoles($result))->toBe(['name' => 'name', 'title' => 'fact'])
        ->and(itemNames($result))->toBe(['A']);
});

it('lets an editor give a single role to a later column ahead of an earlier suggestion', function (): void {
    // The editor gives the group to the second college-like column
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'College', 'School'],
        ['A', 'Medicine', 'Public Health'],
    ]), ['school' => 'group']);

    // Expect the chosen column to hold the group and the earlier one to be a fact
    expect(columnRoles($result))->toBe(['name' => 'name', 'college' => 'fact', 'school' => 'group'])
        ->and($result['items'][0]->group)->toBe('Public Health');
});

it('keeps the first of two columns an editor gave the same single role', function (): void {
    // Both columns chosen as the group
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'One', 'Two'],
        ['A', 'x', 'y'],
    ]), ['one' => 'group', 'two' => 'group']);

    // Expect the first to win
    expect(columnRoles($result))->toBe(['name' => 'name', 'one' => 'group', 'two' => 'fact']);
});

it('lets several columns be filters, facts and options', function (): void {
    // Three filter-like columns, two facts and two options
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Level', 'Type', 'Format', 'Location', 'Locations', 'Online', 'Hybrid'],
        ['A', 'One', 'Two', 'Three', 'Here', 'There', 'yes', 'x'],
    ]));

    // Expect every column to keep its role
    expect(array_values(columnRoles($result)))->toBe(['name', 'filter', 'filter', 'filter', 'fact', 'fact', 'option', 'option'])
        ->and($result['items'][0]->options)->toBe(['Online', 'Hybrid']);
});

it('does not read a hidden column', function (): void {
    // Hide a column that would be a fact
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Notes'],
        ['A', 'Secret'],
    ]), ['notes' => 'hidden']);

    // Expect it among the columns but nowhere in the item
    expect(columnRoles($result))->toBe(['name' => 'name', 'notes' => 'hidden'])
        ->and($result['items'][0]->values)->toBe([])
        ->and($result['items'][0]->searchText())->toBe('a');
});

it('returns the href of a hyperlinked URL cell', function (string $cell, string $url): void {
    // A URL column holding the cell
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'URL'],
        ['A', $cell],
    ]));

    // Expect the address the cell gives up
    expect($result['items'][0]->url)->toBe($url);
})->with([
    'a link with double quotes' => ['<a class="x" href="https://example.edu/a">Read more</a>', 'https://example.edu/a'],
    'a link with single quotes' => ["<A HREF = '/programs/a'>A</A>", '/programs/a'],
    'a link with empty text' => ['<a href="http://example.edu/b"></a>', 'http://example.edu/b'],
    'plain text' => ['  https://example.edu/c ', 'https://example.edu/c'],
    'an uppercase scheme' => ['HTTPS://EXAMPLE.EDU', 'HTTPS://EXAMPLE.EDU'],
    'a site-relative path' => ['/a/b', '/a/b'],
    'a protocol-relative address' => ['//evil.example', ''],
    'a script address' => ['<a href="javascript:alert(1)">x</a>', ''],
    'an address with no scheme' => ['example.edu', ''],
    'an address not at the start' => ['see https://example.edu', ''],
    'an encoded link' => ['<a href="https://example.edu/?a=1&amp;b=2">x</a>', 'https://example.edu/?a=1&b=2'],
    'an unquoted href' => ['<a href=https://example.edu/d>Read</a>', 'https://example.edu/d'],
    'the href ahead of a data-href' => ["<a href='https://example.edu/e' data-href='javascript:x'>t</a>", 'https://example.edu/e'],
    'the href behind a data-href' => ["<a data-href='javascript:x' href='https://example.edu/f'>t</a>", 'https://example.edu/f'],
    'a link across lines' => ["<a\nhref=\"/g\">t</a>", '/g'],
    'a backslash after the first slash' => ['/\\evil.example', ''],
    'a backslash link' => ['<a href="/\\/evil.example">x</a>', ''],
]);

it('splits a cell with several values on commas and semicolons', function (string $cell, array $values): void {
    // A fact column holding the cell
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Campus'],
        ['A', $cell],
    ]));

    // Expect the values
    expect($result['items'][0]->valuesFor('campus'))->toBe($values);
})->with([
    'commas' => ['North, South,East', ['North', 'South', 'East']],
    'semicolons' => ['North; South ;East', ['North', 'South', 'East']],
    'both' => ['North, South; East', ['North', 'South', 'East']],
    'empty and repeated items dropped' => ['North,, North;', ['North']],
    'an empty item between two' => ['North,,South', ['North', 'South']],
    'a number with thousands separators kept' => ['1,250,000; 12,5', ['1,250,000', '12', '5']],
    'one value' => ['North', ['North']],
]);

it('reads cells as plain text', function (): void {
    // Cells with tags, comments, entities and line breaks in every text field
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Credential', 'College', 'Department', 'Description', 'Keywords', 'Notes'],
        [
            "<strong>Nursing</strong>\n &amp; Health",
            '<abbr title="x">BSN</abbr>',
            '<em>Nursing</em>',
            '<span class="d">Adult &#039;Care&#039;</span>',
            '<p>It&apos;s <b>&quot;great&quot;</b>.</p><!-- note -->',
            '<i>rn</i>&nbsp;nurse',
            "Line one\n\nline&nbsp;two",
        ],
    ]));
    $item = $result['items'][0];

    // Expect tags and comments gone, entities decoded and whitespace collapsed
    expect($item->name)->toBe('Nursing & Health')
        ->and($item->subtitle)->toBe('BSN')
        ->and($item->group)->toBe('Nursing')
        ->and($item->subgroup)->toBe("Adult 'Care'")
        ->and($item->description)->toBe('It\'s "great".')
        ->and($item->keywords)->toBe('rn nurse')
        ->and($item->valuesFor('notes'))->toBe(['Line one line two']);
});

it('keeps a less-than sign an editor typed', function (): void {
    // Cells with a literal less-than sign, and an escaped one
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Ages'],
        ['x<y', 'Ages <18 and 3 > 2'],
        ['&lt;b&gt; tag', '<3'],
    ]));

    // Expect the text as typed, and an escaped tag decoded rather than stripped
    expect(itemNames($result))->toBe(['<b> tag', 'x<y'])
        ->and($result['items'][1]->valuesFor('ages'))->toBe(['Ages <18 and 3 > 2'])
        ->and($result['items'][0]->valuesFor('ages'))->toBe(['<3']);
});

it('skips a row whose name is empty', function (): void {
    // Rows with an empty, a blank and a markup-only name
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Campus'],
        ['', 'North'],
        ['  ', 'North'],
        ['<br>', 'North'],
        ['A', 'North'],
    ]));

    // Expect only the named row
    expect(itemNames($result))->toBe(['A']);
});

it('sorts the items in natural alphabetical order', function (): void {
    // Rows out of order, with numbers and mixed case
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Credential'],
        ['item 10', ''],
        ['Item 2', ''],
        ['apple', ''],
        ['Item 2', 'B'],
    ]));

    // Expect "Item 2" before "item 10", case ignored, and the subtitle sorting a repeated name
    expect(itemNames($result))->toBe(['apple', 'Item 2', 'Item 2 (B)', 'item 10']);
});

it('reads rows that are malformed as rows with no cells', function (): void {
    // Rows that are not arrays, lack cells, or hold cells that are not scalars
    $result = new ItemParser()->parse([
        ['cells' => ['Name', 'Count']],
        'not a row',
        ['no' => 'cells'],
        ['cells' => 'not a list'],
        ['cells' => [['nested'], 'x']],
        ['cells' => ['B', 3]],
        ['cells' => ['A']],
    ]);

    // Expect only the readable rows, a number read as text, and a short row read as empty
    expect(itemNames($result))->toBe(['A', 'B'])
        ->and($result['items'][1]->valuesFor('count'))->toBe(['3'])
        ->and($result['items'][0]->values)->toBe([]);
});

it('reads keyed cells in order', function (): void {
    // Cells keyed the way a stored field can arrive
    $result = new ItemParser()->parse([
        ['cells' => ['a' => 'Name', 'b' => 'Campus']],
        ['cells' => [5 => 'A', 9 => 'North']],
    ]);

    // Expect the cells read by position
    expect(itemNames($result))->toBe(['A'])
        ->and($result['items'][0]->valuesFor('campus'))->toBe(['North']);
});

it('reads a keyed list of rows in order', function (): void {
    // Rows keyed the way a stored field can arrive
    $result = new ItemParser()->parse(['h' => ['cells' => ['Name']], 'x' => ['cells' => ['A']]]);

    // Expect the first row as the header
    expect(itemNames($result))->toBe(['A']);
});

it('builds the search text from the name, group, subgroup, keywords, values and options', function (): void {
    // A row with every searchable field
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Credential', 'College', 'Department', 'Level', 'Online', 'Keywords', 'Description'],
        ['Nursing', 'BSN', 'Nursing', 'Undergrad', 'Bachelor; Day', 'Yes', 'RN Nurse', 'Not searched'],
    ]));

    // Expect the fields lowercased and joined by single spaces, without the description
    expect($result['items'][0]->searchText())->toBe('nursing (bsn) nursing undergrad rn nurse bachelor day online');
});

it('works out a role from the values of a column whose header names none', function (): void {
    // Columns with unknown headers: repeating short values, yes/no values, and a short row
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Zone', 'Parking'],
        ['A', 'North', 'yes'],
        ['B', 'North', 'no'],
        ['C', 'South'],
    ]));

    // Expect a filter, and an option whose missing cell counts as empty
    expect(columnRoles($result))->toBe(['name' => 'name', 'zone' => 'filter', 'parking' => 'option']);
});

it('reads the cells after an empty one', function (): void {
    // A row whose middle cell is empty
    $result = new ItemParser()->parse(tableRows([
        ['Name', 'Notes', 'Campus'],
        ['A', '', 'North'],
    ]));

    // Expect the later cell read
    expect($result['items'][0]->valuesFor('campus'))->toBe(['North']);
});

// The normalized header keys: column names with case, spaces and punctuation removed.
// cspell:ignore programname degreetype programlevel programtype oncampus inperson campuslocation programpageurl programpage programurl searchkeywords pageurl typelevel nosuchcolumn
