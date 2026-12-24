One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

- [The block shows a notice instead of the list](#the-block-shows-a-notice-instead-of-the-list)
- [The page shows nothing where the block is](#the-page-shows-nothing-where-the-block-is)
- [The Table field offers no entries](#the-table-field-offers-no-entries)
- [Fixed](#fixed)

## The block shows a notice instead of the list

A person signed in to the Control Panel sees one of these in place of the block:

| Notice | Cause | Fix |
| --- | --- | --- |
| Choose a table in the Filtered List block. | No table entry is chosen. | Choose one in **Table**. |
| The Filtered List block’s table was not found. It may have been deleted. | The chosen entry was deleted, or is not in the collection `source_collection` names. | Choose another table, or restore the entry. |
| The Filtered List block’s table has no name column. Choose the column that holds the names under Column Roles. | No column holds the Name role, or the table has no rows. | Set a column to **Name** under **Column Roles**. |
| The Filtered List block needs a heading. | **Block Heading** is empty, as content imported without one can be. | Fill in **Block Heading**. |

## The block shows unstyled

**Cause:** the block's stylesheet was not published to the host, or the browser cannot load it. The cards, list or table show as plain text, and the table does not stack on a narrow screen; the search, filters, details windows and table sorting still run without it.

**Fix:** run `php artisan vendor:publish --tag=aether-filtered-list --force` on the host, and confirm that `/vendor/aether-filtered-list/frontend/filtered-list.css` loads.

## The search box and filters do not appear

**Cause:** the block's script was not published to the host, or the browser cannot load it. Every item still shows, with its description and link, and the table's headers show as plain text with no sort buttons.

**Fix:** run `php artisan vendor:publish --tag=aether-filtered-list --force` on the host, and confirm that `/vendor/aether-filtered-list/frontend/filtered-list.js` loads.

## The page shows nothing where the block is

**Cause:** the block cannot render, and visitors are never shown why.

**Fix:** sign in to the Control Panel and view the page again to see the notice, then see [the table above](#the-block-shows-a-notice-instead-of-the-list).

## The Table field offers no entries

The **Table** field's selector is empty.

**Cause:** the collection `source_collection` names has no entries, or the site keeps its tables in another collection.

**Fix:** add a table entry to that collection, or set `source_collection` to the collection that holds them (see [Reference](Reference.md)).

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted.
