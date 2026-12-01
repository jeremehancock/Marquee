# Design

## Context

See proposal.md for why. Two things in the current code shape the approach:

- The gallery template already computes `is_linked` for each card, but it means
  "has a mapping **and** Plex is configured", because Send to Plex and Fetch
  from Plex need the server. The fact underneath it, `poster_facts.mapped`, is
  just "a mapping records this poster".
- The gallery delete (`PosterLibrary::delete`) and the orphan delete
  (`OrphanService::delete` / `deleteAll`) share no code. The orphan path keeps
  its own Plex check and is not touched.

## Goals / Non-Goals

**Goals:**

- One definition of "unlinked" used by both the template and the server, so the
  button and the refusal can never disagree.
- A refusal the user can understand, distinct from "that poster does not exist".

**Non-Goals:**

- Listing unlinked posters anywhere (the Orphans screen, a filter, a badge).
  This was considered and declined: putting mapping-less files on the screen
  that has a Delete all button would, after a database reset, offer to delete
  the whole library in one press.
- Any hide or block feature (issue #114). That is a separate request.

## Decisions

### "Unlinked" means no mapping, ignoring the Plex connection

The template gates Delete on `not poster_facts.mapped`, not on `not is_linked`.
Using `is_linked` would show Delete on every poster whenever Plex is
unconfigured or unreachable, and those deletes would still be undone by the
next import once Plex is back. The server uses the same fact: a mapping found by
`PlexItemRepository::findByFilename(category, filename)`.

Alternative considered: deciding on `is_linked` for symmetry with the Plex
actions. Rejected, because the two questions differ. The Plex actions ask "can
I reach the item now?", while Delete asks "would this poster come back?".

### The library reports three outcomes, not a bool

`PosterLibrary::delete` currently returns `bool`, which can't tell "linked" apart
from "missing". It becomes a small enum (plain, since the value is never stored), `PosterDeletion` with
`Deleted`, `NotFound` and `Linked`. The controller maps each to its own flash:
success, the existing "could not be deleted" error, and a linked-poster error
that explains that the poster is linked to Plex and would come back on the next
import, so it can't be deleted from the gallery.

Alternative considered: throwing an exception for the linked case. Rejected,
because a refusal here is an expected answer, not a failure, and the controller
would only catch it to turn it into a flash.

The mapping check runs **before** the file is touched, so a refused request
changes nothing.

### Drop the mapping cleanup from the gallery delete

The gallery delete only removes posters that have no mapping, so its call to
`deleteByCategoryAndFilename` has nothing left to clear. The call and the
repository method (which has no other caller) are removed rather than left as
dead code that suggests linked posters can still reach this path.

### The touch tray needs no change of its own

The action sheet clones the card's overlay markup, so gating the form in
`gallery_results.html.twig` gates it at both widths. A test asserts the form is
missing from a linked card's markup, which covers both.

### A linked poster's action stack shrinks to six, and the grid stays as it is

Without Delete, a linked poster shows six actions instead of seven. The grid's
minimum column width (`public/assets/app.css`, the comment around line 1627)
was sized for seven. It is left unchanged, so the stack fits with spare room,
and the specs, the CSS comment and the pinning test are corrected to say six.

Alternative considered: narrowing the grid to fit six, which would show more
posters per row on narrow desktop windows. Rejected for this change because it
is a visual change that needs checking at several widths, and is better made on
its own.

## Risks / Trade-offs

- **An import links the poster between the check and the file delete.** The
  window is a single request. The worst case is a mapping pointing at a missing
  file, which the next import already repairs (it downloads the poster again
  when the file is missing) and orphan detection already tolerates (its first
  pass drops mappings whose file is gone). Accepted without locking.
- **A user who relied on Delete to make a poster disappear for a day loses
  that.** That behaviour was the misleading part. The linked-poster message
  tells them why, and the README stops implying it.
- **Unlinked posters stay hard to find.** They are rare and are only
  recognisable by opening them (or by the missing Plex actions). Accepted; see
  Non-Goals.

## Migration Plan

No data migration. Shipping the change takes Delete away from linked posters
straight away. Rolling back restores the old template and endpoint, and nothing
written in the meantime depends on the change.
