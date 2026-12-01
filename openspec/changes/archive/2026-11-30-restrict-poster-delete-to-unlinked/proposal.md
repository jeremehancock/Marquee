# Proposal

## Why

The gallery offers Delete on every poster, and its confirmation says the poster
is permanently deleted. For a poster linked to a Plex item that is false: the
next import, manual or scheduled, sees an item it has no record of, treats it as
new, and downloads its poster again. With daily auto-import a deleted poster is
back by the next morning (reported in issue #114). The only posters Delete
removes for good are the ones with no Plex link, because no import can bring
those back, and those are also the only posters the Orphans screen can never
show. Narrowing Delete to them keeps the one case where it does what it says and
removes every case where it misleads.

## What Changes

- The gallery shows Delete only on a poster that has no Plex item mapping. A
  linked poster no longer offers it, at any width, in the hover overlay or the
  touch action tray.
- The delete endpoint refuses a linked poster even when the request is sent
  directly, leaving the file and its mapping untouched and telling the user why:
  the poster is linked to Plex and would come back on the next import.
- A poster whose media has left Plex is still removed from the Orphans screen,
  which is unchanged.
- The README feature list and the orphan FAQ stop implying that every poster can
  be deleted from the gallery, or that every poster is linked.
- **BREAKING** (behavioural): a user can no longer remove a linked poster from
  the gallery. Nothing relied on this lasting, since import restored it.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `poster-library`: "Delete a poster" becomes a delete limited to unlinked
  posters, with refusal of a linked one; the touch action sheet scenario lists
  Delete as present only for an unlinked poster; and "Poster presentation"
  restates its delete-confirmation scenario for an unlinked poster, since a
  Plex-titled poster can no longer be deleted. "Poster cards fit their full
  action stack" and "Related posters action" count six actions for a linked
  poster instead of seven; the grid's minimum column width is kept as it is.

## Impact

- `templates/partials/gallery_results.html.twig`: the delete form renders only
  for an unmapped poster.
- `src/Poster/PosterLibrary.php` and `src/Controller/PosterController.php`: the
  delete refuses a mapped poster and reports a distinct reason.
- Tests: `tests/Unit/Poster/PosterLibraryTest.php` (the mapping-clearing tests
  become refusal tests), `tests/Functional/GalleryTest.php` (fixtures that
  assert the delete form on linked posters), `tests/Functional/CsrfTest.php`
  (still covers the route).
- `README.md`: feature list (line 50) and the orphan FAQ.
- No database, route, or Plex API changes. The Orphans screen and its delete
  path are untouched.
