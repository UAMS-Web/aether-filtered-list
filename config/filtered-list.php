<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Filtered List configuration
|--------------------------------------------------------------------------
|
| The add-on merges this file into the application's config under the
| `filtered-list` key, so `config('filtered-list.table_field')` reads it. The
| host publishes it to `config/filtered-list.php` with:
|
|     php artisan vendor:publish --tag=aether-filtered-list-config
|
| Every key has a default, so a host that publishes nothing gets the values
| below.
|
*/

return [

    // The handle of the collection whose entries hold the tables a block can show.
    'source_collection' => 'tables',

    // The handle of the field on those entries that holds the table data.
    'table_field' => 'table_data',

    // The longest value, in characters, a column may hold and still take the
    // filter role by default.
    'filter_max_length' => 40,

    // The most distinct values a column may hold and still take the filter
    // role by default.
    'filter_max_choices' => 12,

    // The values read as yes, the same spellings the WordPress plugin reads. A
    // column holding only yes and no values takes the option role by default.
    'yes_values' => ['yes', 'y', 'x', 'true', '1'],

    // The values read as no, the same spellings the WordPress plugin reads.
    'no_values' => ['no', 'n', 'false', '0'],

    // The most choices a filter shows as checkboxes; a filter with more choices
    // is shown as a dropdown.
    'checkbox_max_choices' => 8,

];
