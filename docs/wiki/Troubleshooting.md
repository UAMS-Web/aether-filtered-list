One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

- [The block says it needs a table or a heading](#the-block-says-it-needs-a-table-or-a-heading)
- [The block says it is not shown yet](#the-block-says-it-is-not-shown-yet)
- [The Table field offers no entries](#the-table-field-offers-no-entries)
- [Fixed](#fixed)

## The block says it needs a table or a heading

The page shows "The Filtered List block needs: a table, a heading." or names one of them.

**Cause:** the block was saved, or its content imported, without a table entry or without a heading.

**Fix:** edit the page, choose a table in **Table** and fill in **Block Heading**, then save.

## The block says it is not shown yet

The page shows "The Filtered List block for <heading> is not shown yet: its list display arrives in a later release."

**Cause:** the block is complete, and this release does not yet render the list.

**Fix:** none in this release; the display styles arrive in later releases.

## The Table field offers no entries

The **Table** field's selector is empty.

**Cause:** the collection `source_collection` names has no entries, or the site keeps its tables in another collection.

**Fix:** add a table entry to that collection, or set `source_collection` to the collection that holds them (see [Reference](Reference.md)).

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted.
