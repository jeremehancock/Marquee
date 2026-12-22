# Leave unrelated collections out of a matching set

## Why

A matching set lists collections that have nothing to do with it. Opening the Austin Powers set also offers to change a "Will Ferrell" collection, and the Ready or Not set offers to change a "Horror" collection, only because each holds one of the set's films. They start unticked, but they look like a mistake, and one stray tap would put the wrong poster on them.

## What Changes

- A Plex collection is listed in a matching set only when one of these is true:
  - its name agrees with the set's collection, as today
  - more than half of the films it holds are matched by the set
  - the user opened the set from it
- What starts ticked does not change. A collection listed only because of its films still starts unticked, so "Austin Powers Trilogy" is offered for "Austin Powers Collection" but not chosen for the user.
- The README and the testing guide describe the new rule.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `poster-sources`: a collection that merely shares a film with a set is no longer offered.

## Impact

- `src/Poster/Source/MatchingSet.php` and `tests/Unit/Poster/MatchingSetTest.php`.
- `README.md` and `docs/testing.md`.
- No change to the poster API on tvtime.dev, the database, settings, or the review screen itself. The films a collection holds are already recorded by the import.
