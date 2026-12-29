Each column of the table plays one role in the block. **Column Roles** lists the columns of the chosen table, each with the role the block gives it, and an editor changes a role only where the suggestion is wrong.

## The roles

The examples use a table of degree programs, as in [the spreadsheet template](The-spreadsheet-template.md).

| Role | What the block does with the column | Example column and value |
| --- | --- | --- |
| Name | The item's name: the card's title, the details window's title, and the table's first column. A row with no name is left out. One column holds it, and a table needs one. | **Name**: `Nursing` |
| Subtitle | Shown in parentheses after the name. | **Subtitle**: `BSN`, shown as "Nursing (BSN)" |
| Group | Shown under the name, and offered as a dropdown filter of every group in the table. | **Group**: `College of Nursing` |
| Subgroup | Shown after the group on a card, and in its own column of the sortable table. The compact list does not show it. Searchable. Not a filter. | **Subgroup**: `Department of Physician Assistant Studies` |
| Filter | A filter group built from the column's values, with the column's header as its name; the card shows the values too. Several values in a cell are separated by commas or semicolons, and the item matches any of them. | **Format**: `On Campus, Hybrid` |
| Fact | Shown on the card, under the column's header, and searchable. Not a filter. | **Location**: `Little Rock` |
| Yes/no option | Each such column is one choice in a single shared filter group, named **Options** unless **Yes/No Options Group Name** says otherwise. A yes value shows the column's header on the card. | **Evening Classes**: `Yes` |
| Description | The text in the details window. The search box does not read it. | **Description**: `Prepare to practice pharmacy.` |
| Page link | The item's page: the "Visit the page for" link in the details window, and the name's link in the sortable table. Only an `https://` or `http://` address, or a path on the site starting with `/`, is kept. | **Page URL**: `https://nursing.uams.edu/` |
| Search keywords | Extra words the search box matches. Never shown. | **Search Keywords**: `RN, registered nurse` |
| Do not use | The column is not read: not shown, not searchable, not a filter. | **Internal Notes**: `Check with the dean` |

Name, Subtitle, Group, Subgroup, Description, Page link and Search keywords belong to one column each. When two columns are given one of them, the first keeps it and the other is shown as a fact; **Column Roles** says "Another column holds the … role." beside it.

## How the block suggests a role

With no role chosen, each column gets a suggestion, worked out in this order:

1. **A known header decides.** Matching ignores case, spaces and punctuation. A header repeated in a second column suggests the same role again only for Name, Subtitle, Group, Subgroup, Description, Page link and Search keywords, so that column is shown as a fact; a repeated header for any other role is judged by the column's values, by the rules below.

   | Role | Headers |
   | --- | --- |
   | Name | Name, Title, Program Name, Program |
   | Subtitle | Subtitle, Credential, Degree, Degree Type, Abbreviation |
   | Group | Group, Category, College, School |
   | Subgroup | Subgroup, Subcategory, Department, Dept |
   | Filter | Program Level, Level, Levels, Program Type, Type, Format |
   | Fact | Location, Locations, Campus Location |
   | Yes/no option | On Campus, Online, Hybrid, In Person |
   | Description | Description, Summary |
   | Page link | Page URL, Page, URL, Link, Program Page URL, Program Page, Program URL |
   | Search keywords | Search Keywords, Keywords, Tags |

2. **An empty column is a fact.**
3. **A column holding only yes and no values is a yes/no option.** Yes is `yes`, `y`, `x`, `true` or `1`, and no is `no`, `n`, `false` or `0`, in any case; a site can change both lists (see [Reference](Reference.md)).
4. **A column of short, repeating values is a filter.** Every value must be under 40 characters and hold no digit, some value must appear more than once, and there must be no more than 12 different values. A site can change both limits.
5. **Anything else is a fact.**

## Which filters show

- **Group** is always a dropdown, however few its choices.
- **A Filter column** with up to 8 choices is shown as checkboxes, and one with more as a dropdown. A site can change that number (see [Reference](Reference.md)).
- **The yes/no options** are always checkboxes, one for each column that some item says yes to.
- **A filter with fewer than two choices is hidden**, whichever of these it is, since it could not narrow the list.

## Changing a role

Choose another role in the column's select. **Column Roles** shows "Suggested: …" beside a role you chose, and **Reset** puts the suggestion back. Only the roles you change are stored, keyed by the column's header, so:

- a column added to the table later takes its suggested role;
- renaming a column's header drops the role chosen for it, and the new header gets its own suggestion;
- choosing another table clears every role chosen for the first.

## Reference

- [Update a list](Update-a-list.md): what happens to the roles when the table changes.
- [Troubleshooting](Troubleshooting.md): the notices **Column Roles** shows.
