# Aether Filtered List

A Statamic add-on that adds a page builder block showing a table as a searchable, filterable list of cards in UAMS branding.

The add-on registers the Filtered List block with the page builder, lets an editor set each column's role, and renders the table, read from the table entry on every request, as cards, a compact list or a sortable table. A script searches and filters the items in every style, opens each card's or row's details in a window, and sorts the table by any column; without it, every item shows its description and link. A stylesheet gives the block its UAMS look. A site or another add-on can offer a display style of its own by registering it on the add-on's `StyleRegistry`; the [wiki](https://github.com/UAMS-Web/aether-filtered-list/wiki/Register-a-display-style) shows how.

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later
- The Aether page builder (`uams-web/aether-page-builder`) 0.9 or later, which Composer installs with the add-on

## Installation

```bash
composer require uams-web/aether-filtered-list
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-filtered-list-config
```

The block's script and stylesheet are published to `public/vendor/aether-filtered-list/frontend/` with the add-on's other built files. `php artisan statamic:install` publishes them after a `composer update`; to publish them by hand:

```bash
php artisan vendor:publish --tag=aether-filtered-list --force
```

Each block loads the script and the stylesheet itself, so a page without the block requests neither. The stylesheet styles only the block's own class names, and leaves the band's background and heading to the theme.

## Where the data comes from

A block shows one table entry: an entry in the collection `source_collection` names (`tables` by default), whose `table_field` (`table_data` by default) holds the table as rows of cells, the header first. These are the entries and the field that [`uams-web/aether-tables`](https://github.com/UAMS-Web/aether-tables) gives the `tables` collection: the table an editor pastes or imports a spreadsheet into. The Table set that add-on registers shows either a table typed into the set or, with **Select a Table entry from the Tables collection**, one of these entries. One table entry can therefore feed a Table set on one page and a Filtered List block on another, and a change to the entry shows on both. This add-on reads those entries and changes none of them, and does not require `aether-tables`: a site that keeps its tables in another collection or field points the two settings there.

The block reads the table on every request and gives each column a role from its header and values, which an editor can change under **Column Roles**. The wiki's [spreadsheet template](https://github.com/UAMS-Web/aether-filtered-list/wiki/The-spreadsheet-template) ([`docs/templates/filtered-list-template.xlsx`](docs/templates/filtered-list-template.xlsx), built by `scripts/build-spreadsheet-template.php`) is a table whose every column takes the right role on import, and [Column roles](https://github.com/UAMS-Web/aether-filtered-list/wiki/Column-roles) explains each role.

## Configuration

The settings are read under the `filtered-list` key, and publishing writes them to `config/filtered-list.php`. Every key has a default, so a host that publishes nothing gets the values below.

| Key | Default | What it sets |
| --- | --- | --- |
| `source_collection` | `tables` | The collection whose entries hold the tables a block can show. |
| `table_field` | `table_data` | The field on those entries that holds the table data. |
| `filter_max_length` | `40` | The longest value, in characters, a column may hold and still take the filter role by default. |
| `filter_max_choices` | `12` | The most distinct values a column may hold and still take the filter role by default. |
| `yes_values` | `yes`, `y`, `x`, `true`, `1` | The values read as yes. A column holding only yes and no values takes the option role by default. |
| `no_values` | `no`, `n`, `false`, `0` | The values read as no. |
| `checkbox_max_choices` | `8` | The most choices a filter shows as checkboxes; a filter with more is shown as a dropdown. |

## The block

With the add-on installed, the page builder's picker offers **Filtered List** in its Interactive group, under the handle `uamsweb_block_filtered_list`. Its fields are served as the fieldset `aether-filtered-list::uamsweb_block_filtered_list`, and the host's templates render it through `partial:page_builder/uamsweb_block_filtered_list`, which a view of the same name in the host's `resources/views` overrides.

The table field offers only entries of the collection `source_collection` names. Once a table is chosen, the **Column Roles** field lists its columns, each with the role its header and values suggest, and an editor can change any of them. Only the roles an editor changes are stored, keyed by the column's normalized header, so a column added to the table later takes its suggested role. The field reads the columns from the Control Panel route `filtered-list/tables/{table}/columns`, which answers to a user who can edit that table entry. To turn the block off without removing the add-on, list its handle in the page builder's config:

```php
// config/aether-page-builder.php
'blocks' => [
    'disabled' => ['uamsweb_block_filtered_list'],
],
```

## License

MIT. See [`LICENSE`](LICENSE).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest.
