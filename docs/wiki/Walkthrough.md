By the end of this page you will have a page with a Filtered List block that points at a table entry.

It assumes the add-on is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-filtered-list#installation)) on a site whose pages use the Aether page builder, with a `tables` collection whose entries hold a table in a `table_data` field. A site that keeps its tables elsewhere sets `source_collection` and `table_field` first (see [Reference](Reference.md)).

## Before you start

The block shows a table entry, so the table comes first. [The spreadsheet template](The-spreadsheet-template.md) is the quickest start: import it into a table entry and every column takes the right role.

## 1. Add the block

Edit a page in the Control Panel, open its page builder field, and choose **Filtered List** from the **Interactive** group. The block's fields open.

## 2. Choose the table and name the list

Pick the table entry in **Table**; the field offers only entries of the configured collection, and holds one. **Column Roles** then lists the table's columns, each with the role its header and values suggest; change a role only where the suggestion is wrong, and **Reset** puts it back. A notice appears when the table has no header row or no column holds the Name role. Fill in **Block Heading**, which is required and always shown as a level-two heading unless **Hide the block heading?** is on. Leave **Display Style** at **Cards with filters**, or choose **Compact list** or **Sortable table**.

## 3. Save and view the page

Save the entry and view the page. The block shows its heading, the item count and a card for each row with a name: the name as a level-three heading, the group, the facts, and the description with a link named "Visit the page for" the item. A row with no name is left out. **Compact list** shows a row per item instead: its name and a line of its group and facts, separated by bars. **Sortable table** shows a row per item with its name linked to its page and a column for the group, subgroup, each filter and fact, and the yes/no options; each column header sorts the table, and on a narrow screen each row stacks with its cells labeled.

Above the items, in every style, a search box and the filters narrow the list: ticking more boxes in one group shows more items, and a choice in another group narrows them. The count under the form says how many are shown. Each name with a description or link opens a window holding them; Escape closes it. Without the script, the form stays hidden and each card shows its description and link instead.

When the block cannot render (no table, a deleted table, no name column or no heading), a person signed in to the Control Panel sees a notice saying why, and visitors see nothing (see [Troubleshooting](Troubleshooting.md)).

**Note:** **Block Description** holds 518 characters at most, and with **Include a Link to More** on, the button text and URL are required.

## Go further

- [Column roles](Column-roles.md): what each role does, and how the block suggests one.
- [Update a list](Update-a-list.md): change the table after the block is on a page.
- [Accessibility](Accessibility.md): what visitors get, and how it was checked.
- [Register a display style](Register-a-display-style.md): offer a style of your own from another add-on.
- [Turn the block off](Turn-the-block-off.md): hide the block from the picker on a site that should not offer it.
