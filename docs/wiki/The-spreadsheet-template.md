The spreadsheet [`filtered-list-template.xlsx`](https://github.com/UAMS-Web/aether-filtered-list/raw/main/docs/templates/filtered-list-template.xlsx) is a starting point for a table the block reads. One row on its **List** sheet is one item: a program, a medication, a provider. Import it into a table entry, and the block shows it with no column roles to set. The sample rows are degree programs; any spreadsheet with a header row works too.

## Steps

1. Download the template, and replace the six sample rows with your own. Their descriptions are placeholders and their details are not verified.
2. Delete the columns you do not need, and add any you collect (see [The columns](#the-columns)). Keep **Name**.
3. Save the file with the **List** sheet first in the workbook. The importer reads only the first sheet.
4. In the Control Panel, create a table entry, then import the file into its table the way the site imports any spreadsheet: upload it to the table spreadsheets asset container, select it in the entry's importer field, and activate the import (the Aether Tables wiki page [Importing a spreadsheet](https://github.com/UAMS-Web/aether-tables/wiki/Importing-a-spreadsheet) has the details). Save the entry.
5. Add a Filtered List block to a page and choose the entry in **Table** (see [Walkthrough](Walkthrough.md)). **Column Roles** lists every column with the role it takes; none needs changing.

## The sheets

- **List**: the data. Row 1 is the header; items start on row 2. This is the only sheet the importer reads, so it stays first.
- **Lists**: the choices behind the Level, Group and Format dropdowns. Add a group here and the dropdown offers it. A dropdown suggests; it accepts any other value too.
- **Instructions**: a short version of this page for the people filling in the sheet.

## The columns

The block reads each column by its header text, not its position, so columns can be reordered, renamed or deleted. Header matching ignores case, spaces and punctuation, so `Page URL`, `page url` and `PAGE-URL` all work. [Column roles](Column-roles.md) says what each role does and how a column you add gets one.

| Column | Role it takes | What it holds | Where it shows |
| --- | --- | --- | --- |
| Name | Name | The item's name, without a subtitle: `Nursing`, `Aspirin`. Required: a row without one is left out. | The card's title and the details window's title. |
| Subtitle | Subtitle | A short addition: `BSN`, `PharmD`, `81 mg`. | In parentheses after the name: `Nursing (BSN)`. |
| Group | Group | One group, such as a college, a drug class or a clinic. | Under the name, and as a dropdown filter. |
| Subgroup | Subgroup | Free text, such as a department. | After the group. |
| Level | Filter | For programs, `Undergraduate`, `Graduate`, `Professional` or `Certificate`. Several are separated by commas. | On the card, and as a filter. |
| Format | Filter | `On Campus`, `Online`, `Hybrid`, or other words. Several are separated by commas. | On the card, and as a filter. |
| Location | Fact | Campuses or cities, separated by commas. | On the card. Also searchable. |
| Evening Classes, Part Time | Yes/no option | `Yes` or `No`. | Each is a choice in one shared filter group, named **Options** unless **Yes/No Options Group Name** says otherwise, and the yes choices show on the card. |
| Description | Description | Plain sentences. | The details window. |
| Page URL | Page link | The full `https://` address, or a path on the site starting with `/`. Other addresses are dropped. | The "Visit the page for" link in the details window, and the name's link in the sortable table. |
| Search Keywords | Search keywords | Extra words people may search for, separated by commas. | Nowhere. They only make the search box find the item. |

The yes/no columns are recognized from their values: any column holding only yes and no values (`Yes`, `No`, `Y`, `N`, `X`, `True`, `False`, `1`, `0`, or blank) is one. Rename them, or add more, the same way.

## How the importer reads the file

- **Only the first sheet is imported.** Keep **List** first.
- **Every cell is kept as plain text.** Bold, italics and colors are dropped, and a typed URL keeps its address.
- **Each cell is trimmed**, and a row shorter than the header is filled out with empty cells.

## Reference

- [Column roles](Column-roles.md): what each role does, with an example.
- [Update a list](Update-a-list.md): changing the table after the block is on a page.
