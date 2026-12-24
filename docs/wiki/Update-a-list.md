The block reads its table entry each time the page is shown, so a change to the table appears on every page that shows it, with no edit to the pages.

## Steps

1. Open the table entry the block shows (its **Table** field names it).
2. Change the table in one of two ways:
   - Edit the rows in the entry's table field, or
   - Import the updated spreadsheet into the same entry, the way it was first imported (see [The spreadsheet template](The-spreadsheet-template.md)). The import replaces the whole table.
3. Save the entry, and view a page with the block. The change is there.

## What changes with the table

- **A new row** shows as a new item, in alphabetical order by name. A row with no name is left out.
- **A removed row** is gone from the block.
- **A new column** takes the role its header and values suggest (see [Column roles](Column-roles.md)). Open the block's **Column Roles** to check it.
- **A renamed column** loses any role chosen for it under its old header and takes its suggestion. Choose the role again if the suggestion is wrong.
- **A column whose values change** can be suggested a different role: a filter column whose values become long or numeric is suggested as a fact. A role chosen in **Column Roles** stays as chosen.

## Hiding an item for a while

Clear the row's **Name** cell and keep the rest. The block leaves out a row with no name, and the row's details stay in the table for later.

## Reference

- [Column roles](Column-roles.md): the roles and how they are suggested.
- [Troubleshooting](Troubleshooting.md): what each notice means.
