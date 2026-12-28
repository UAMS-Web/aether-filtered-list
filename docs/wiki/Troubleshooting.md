One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

- [The block shows a notice instead of the list](#the-block-shows-a-notice-instead-of-the-list)
- [Column Roles shows a notice](#column-roles-shows-a-notice)
- [A column has the wrong role](#a-column-has-the-wrong-role)
- [The block shows unstyled](#the-block-shows-unstyled)
- [The search box and filters do not appear](#the-search-box-and-filters-do-not-appear)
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

## Column Roles shows a notice

The **Column Roles** field shows one of these in place of, or above, the list of columns:

| Notice | Cause | Fix |
| --- | --- | --- |
| Choose a table to list its columns. | No table entry is chosen yet. | Choose one in **Table**. |
| The table has no header row, so the block has no columns to read. | The chosen table is empty. | Add a header row and the items to the table, or import the [spreadsheet template](The-spreadsheet-template.md). |
| No column holds the Name role, so the block shows no items. Give one column the Name role. | No column's header is one the block reads as a name, or the name column was given another role. | Set the column holding the names to **Name**. |
| You cannot edit the chosen table, so its columns cannot be listed. | Your account cannot edit that table entry. | Ask someone who can edit it, or choose another table. |
| The chosen table was not found among the tables this block can show. | The entry was deleted, or is not in the collection the block reads tables from. | Choose another table, or restore the entry. |
| The table's columns could not be loaded. Save the page and reload it to try again. | The request for the columns failed. | Save the page and reload it. If it happens again, [report a problem](https://github.com/UAMS-Web/aether-filtered-list/issues). |

Beside a column, "Suggested: …" means you chose a role other than the suggestion, and **Reset** puts the suggestion back. "Another column holds the … role." means an earlier column already holds a role only one column may hold, so this one is shown as a fact.

## A column has the wrong role

**Cause:** the column's header is not one the block knows, so its values decided the role (see [Column roles](Column-roles.md#how-the-block-suggests-a-role)). A column of program lengths such as "4 years", for example, holds digits, so it is suggested as a fact rather than a filter.

**Fix:** choose the role under **Column Roles**. The choice is kept until the column's header changes.

## The block shows unstyled

**Cause:** the block's stylesheet was not published to the host, or the browser cannot load it. The cards, list or table show as plain text, and the table does not stack on a narrow screen; the search, filters, details windows and table sorting still run without it.

**Fix:** run `php artisan vendor:publish --tag=aether-filtered-list --force` on the host, and confirm that `/vendor/aether-filtered-list/frontend/filtered-list.css` loads.

## The search box and filters do not appear

**When this is on purpose:** a list with one item has no search box or filters, since there is nothing to narrow, and a block with **Show Search and Filters** off has none either. A single filter is also left out when it has fewer than two choices (see [Column roles](Column-roles.md#which-filters-show)).

**Cause:** otherwise, the block's script was not published to the host, or the browser cannot load it. Every item still shows, with its description and link, and the table's headers show as plain text with no sort buttons.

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
