# Aether Filtered List

A Statamic add-on that adds a page builder block showing a table as a searchable, filterable list of cards in UAMS branding.

The add-on holds its service provider and configuration so far. The block, its display styles and its editor documentation are tracked by the open issues in this repository.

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

## License

MIT. See [`LICENSE`](LICENSE).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest.
