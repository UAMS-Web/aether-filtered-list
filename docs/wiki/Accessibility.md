What the block does for visitors who use a keyboard, a screen reader, zoom or high-contrast settings, what an editor can do to keep a list accessible, and how each point was checked.

## What visitors get

- **Every item without the script.** With JavaScript off or the script blocked, every item shows with its description and page link, and the search form stays hidden rather than showing controls that do nothing.
- **Labeled search and filters.** The search box has a label, each filter group is a fieldset named by the column's header, and the group dropdown has a label.
- **A count that is announced.** After each search or filter change, the count under the form ("Showing 2 of 6 programs") is announced to screen readers, and focus stays where the visitor left it. Hidden items leave the tab order.
- **A details window that behaves like one.** A name opens the window with focus on its title; Tab stays inside the window; Escape or the close button closes it and returns focus to the name that opened it.
- **A sortable table that says how it is sorted.** Each column header is a button; the sorted header reports the order to screen readers (ascending or descending), and focus stays on the button. Below 48em of width, each row stacks with every cell labeled by its column, and the table keeps its table roles.
- **Contrast.** Text is at least 4.5:1 against its background, and control borders and the focus ring at least 3:1, on the white and the gray band background.
- **Zoom and narrow screens.** At 320 pixels wide, with the WCAG text spacing override applied, nothing scrolls sideways or is clipped.
- **Motion, forced colors and print.** The card hover shadow is off under reduced motion; under forced colors every control stays visible, drawn with a border or as a native checkbox; a printed page shows every item with its description and link, and no form.

## What an editor can do

- **Give the block a heading that names the list.** It is the block's level-two heading, and the table's caption.
- **Keep the nouns right.** **One Item Is a** and **Several Items Are** make the count read "6 programs"; leave them blank and it reads "6 items".
- **Write descriptions as plain sentences**, and keep table cells as plain text.
- **Name columns as visitors would read them.** A filter group and a fact take the column's header as their name.
- **Give every item a page link where it has a page.** The link's text names the item ("Visit the page for Nursing (BSN)"), so it reads clearly out of context.

## How it was checked

Each point above is checked by an automated test that runs on every pull request, against the markup the block renders:

| What | How |
| --- | --- |
| Automated rules | [axe-core](https://github.com/dequelabs/axe-core) reports no violations for every display style, with the form shown and a details window open, in Chromium with color contrast on both band backgrounds, and on the stacked table. It also runs over each style in jsdom. |
| Contrast | Every visible text, control border and the focus ring is measured in Chromium against what is behind it, for every style on both backgrounds. |
| Keyboard and focus | Playwright drives the details window (focus on open, Tab kept inside, Escape and the close button, focus returned), the search and filters (focus never moves, hidden items out of the tab order), and the table's sort buttons from the keyboard. |
| Screen reader announcements | The tests check the live count's text after each change, and `aria-sort` on the sorted header and no other. |
| Zoom and narrow screens | Each style at 320 pixels wide under the WCAG 1.4.12 text spacing override. |
| Without the script or the stylesheet | The cards page with each blocked. |
| Motion, forced colors and print | Reduced motion, Chromium's forced-colors emulation, and print media, on the cards style. |

These are automated checks. They do not replace a pass with a screen reader by a person, which is still worth doing on a page before it goes live.

## Reference

- [Column roles](Column-roles.md): how the filters and facts get their names.
- [`docs/DEVELOPMENT.md`](https://github.com/UAMS-Web/aether-filtered-list/blob/main/docs/DEVELOPMENT.md): the test files and how to run them.
