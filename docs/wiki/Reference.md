The add-on's settings, and the fields of the Filtered List block.

## Configuration

The settings are read under the `filtered-list` key. Publish them to `config/filtered-list.php` with `php artisan vendor:publish --tag=aether-filtered-list-config`; every key has a default, so a site that publishes nothing gets the values below.

| Key | Values | Default | Effect |
| --- | --- | --- | --- |
| `source_collection` | a collection handle | `tables` | The collection whose entries the block's **Table** field offers. |
| `table_field` | a field handle | `table_data` | The field on those entries that holds the table data. |
| `filter_max_length` | a number of characters | `40` | The longest value a column may hold and still take the filter role by default. |
| `filter_max_choices` | a number | `12` | The most distinct values a column may hold and still take the filter role by default. |
| `yes_values` | a list of strings | `yes`, `y`, `x`, `true`, `1` | The values read as yes. A column holding only yes and no values takes the option role by default. |
| `no_values` | a list of strings | `no`, `n`, `false`, `0` | The values read as no. |
| `checkbox_max_choices` | a number | `8` | The most choices a filter shows as checkboxes; a filter with more is shown as a dropdown. |

## Example

```php
// config/filtered-list.php
return [
    'source_collection' => 'program_tables',
];
```

## The block

**Column Roles** stores only the roles an editor changes, keyed by the column's normalized header (lowercase letters and digits), and clears them when another table is chosen. Name, Subtitle, Group, Subgroup, Description, Page link and Search keywords go to one column each: a column chosen for one takes it first, then the first column that suggests it, and any other is shown as a fact. The roles are Name, Subtitle, Group, Subgroup, Filter, Fact, Yes/no option, Description, Page link, Search keywords and Do not use.

The block's handle is `uamsweb_block_filtered_list`, in the page builder's Interactive group. Its fields are the fieldset `aether-filtered-list::uamsweb_block_filtered_list`, and the host renders it through `partial:page_builder/uamsweb_block_filtered_list`, which a view of the same name in the host's `resources/views` overrides.

| Field | Handle | Required | Default |
| --- | --- | --- | --- |
| Table | `table` | yes | |
| Column Roles | `column_roles` | no | each column's suggested role |
| Display Style | `display_style` | yes | `cards` (also `list`, `table`, and any [registered style](Register-a-display-style.md)); a saved value no longer registered renders as `cards` |
| One Item Is a / Several Items Are | `item_singular`, `item_plural` | no | `item` and `items`; the two nouns are used only when both are filled in |
| Block Heading | `block_heading` | yes | |
| Hide the block heading? | `hide_block_heading` | no | off |
| Block Description | `block_description` | no, 518 characters at most | |
| Show Search and Filters | `show_filters` | no | on |
| Yes/No Options Group Name | `options_label` | no | |
| Content Width | `content_width` | yes | `wide` (also `content`) |
| Search and Filter Width | `filters_width` | yes | `content` (also `wide`) |
| Background Color | `background_color` | yes | `bg-auto` (also `bg-white`, `bg-gray`) |
| Include a Link to More | `more_query` | no | off |
| Introduction, Button Text, Button URL, Link Description | `more_heading`, `more_button_text`, `more_button_url`, `more_button_link_description` | Button Text and Button URL, when Include a Link to More is on | |
