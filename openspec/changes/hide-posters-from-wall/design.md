# Design

## Context

See proposal.md for why. What the current code already decides:

- The slideshow (`PosterWallService`) lists poster **files** for Movies and TV
  Shows. It knows filenames, and nothing about Plex.
- Now Playing (`NowPlayingService`) asks Plex what is streaming and never touches
  the library. A session currently carries titles and artwork paths but not the
  item's Plex id (its rating key).
- The database links the two: each imported poster's row holds its filename,
  rating key, TMDB id where Plex knows it, and the collections it belongs to.
- The database is specified as a cache that is safe to delete, and the project
  refuses to keep anything there that Plex cannot rebuild.
- The wall needs no sign-in, and its spec forbids it changing anything.

```
  gallery card --POST--> hidden list (wall-hidden.json) <--POST-- Settings
                                 |
                          "is this hidden?"
              +------------------+------------------+
              |                  |                  |
        slideshow batch     Now Playing      public image address
        (leave out)         (leave out)      (404)

  import / auto-import / orphans / export:  never read the list
```

## Goals / Non-Goals

**Goals:**

- One place answers "is this hidden?", so the slideshow, Now Playing, the image
  address, the card label and Settings cannot disagree.
- Import code is not touched at all, which is the surest proof it is unaffected.

**Non-Goals:**

- A rule that hides a collection's future movies.
- Hiding posters with no Plex link. There is nothing lasting to identify one by,
  and the gallery already offers Delete for it.
- A hidden badge or filter in the gallery. The button's label and the Settings
  list carry the state.

## Decisions

### A file of its own, not the database or settings.json

The list lives in `/config/data/wall-hidden.json`, following the pattern of the
settings and connection stores (owner-only file, written to a temporary file and
renamed so a reader never sees half of it).

- **A database column** would be the least code, but deleting the database is a
  documented, safe reset. It would put every hidden title back on a TV without a
  word.
- **`settings.json`** is already a safe place and holds the excluded libraries
  list. But each entry here needs four facts, it changes from the gallery rather
  than the settings form, and every `SettingKey` implies a seedable setting. It
  would be the only entry that is really data.

Each entry holds:

| Field | Example | Used for |
|---|---|---|
| `rating_key` | `"4821"` | Matching the exact Plex item |
| `type` | `"movie"` | TMDB numbers movies and shows separately, so 603 can be both |
| `tmdb_id` | `"603"` or null | Matching the same title under another rating key |
| `title` | `"The Matrix (1999)"` | Naming it in Settings, even with no poster left |

Two details the existing stores do not need:

- **A lock around read-change-write.** Pressing Hide on several posters quickly
  sends overlapping requests, and without a lock one could overwrite another.
- **Failures are reported.** The settings store ignores a failed write. Here the
  user would be told a poster is hidden when it is not, so the store reports it
  and the action shows an error. An unreadable (damaged) file counts as nothing
  hidden, is logged, and is set aside under another name before the next write
  rather than overwritten.

### An item is hidden if its rating key matches, or its type and TMDB id do

- **Rating key alone** loses the choice when a title is removed and re-added in
  Plex, because Plex gives it a new key. It also leaves the second copy showing
  when a film is in both "Movies" and "4K Movies", which looks like a bug on a
  wall that shows titles.
- **TMDB id alone** cannot hide something Plex has not matched.

So either is enough. Hiding one copy hides every copy, and Show on wall removes
every entry that matches, so no copy can be left stuck.

### One service answers, and does nothing when the list is empty

A new service in `App\Poster\Wall` wraps the store. With an empty list, which is
most installs, the wall does no database work it does not do today.

- **Slideshow:** drop hidden files before shuffling and cutting to 30, so a
  batch is never short. Filenames are turned into identities with the existing
  per-category read.
- **Image address:** look up the one requested file and return 404 if hidden.
  Without this, "hidden" posters stay fetchable without a sign-in. It also
  makes a running wall skip most hidden posters it had already queued, since the
  wall skips images that fail to load.
- **Now Playing:** `PlexSession` gains a rating key, read from `ratingKey` for a
  movie and `grandparentRatingKey` (the show) for an episode. The tile is dropped
  when it is hidden. The TMDB id comes from our own row for that key, so an item
  never imported is matched by rating key only. Live TV has no library item and
  is never hidden.

### A direct button, with one form that states what it wants

One button on the card posts to `POST /library/{category}/wall` with the filename
and the wanted state. It sends "hide" or "show", never "toggle", so a label that
is out of date or a double press can never do the opposite of what it says.

A window of per-poster settings was considered, as floated on the issue. With one
setting in it, it adds a step to every use and another overlay to manage for
keyboard focus. If more per-poster settings arrive, this can move into one.

The button appears when the poster has a Plex mapping, not only while Plex is
reachable, since nothing here talks to Plex. Refusals happen on the server too:
TV Seasons and unlinked posters are rejected whatever the page offered.

The stack goes from six to seven actions, which is the number the card size was
set for, so the grid does not change.

### Updating the card without redrawing the grid

Existing actions either redraw nothing, swap one card's image, or redraw the
whole grid. A redraw would lose a phone user's place after scrolling through
several pages. So the form declares a fourth kind, `data-refresh="wall"`: on
success the script changes the label, icon and wanted state in place, on this
card and on any other card on screen for the same title or for a movie in the
collection acted on.

The script learns whether it worked from a JSON answer, as changing a poster from
a matching set already does, and not from the message on a redirected gallery page.
There is one such message per session, so two posters hidden quickly could each be
given the other's result. A browser without scripting still gets the redirect and
the message.

It is **one** button whose contents change, not a pair swapped by hiding one.
Hiding the button that was just pressed would drop a keyboard user's focus to the
top of the page.

A collection's own label is not recalculated when one of its movies is changed
beside it. It catches up at the next render, and until then pressing it still
does exactly what it says.

### Hiding a collection hides its movies now, one by one

Pressing it adds an entry for each movie Marquee recorded in that collection. It
is a shortcut, not a rule.

A rule ("anything in this collection is hidden") would also cover movies added
later. But a movie could then be hidden by itself, by one collection, or by
several, and Show on wall on that movie would need exceptions to the rule to
work. The shortcut has none of that. The cost: a movie that joins the collection
later shows until the button is pressed again.

The label is worked out from the movies: **Show all on wall** only when every one
is hidden, otherwise **Hide all from wall**. The All view already has the movies'
facts in memory. The Collections view does not, so it reads Movies as well: one
extra read, and `poster-library` is amended to say so.

Marquee only records members for collections in movie libraries. A collection
with no recorded movies does not offer the action.

### Settings lists what is hidden

Without a list, a hidden title can only be found by remembering it. The section
has one checkbox per title, "Select a title to show it on the wall again", saved
with the rest of the form.

The form submits only the titles to put back, never the whole list. Otherwise,
saving a Settings page left open since yesterday would undo anything hidden since.

Titles are stacked one per row. The columns used for library names suit short
labels; movie titles vary too much in length to line up.

Hiding a collection can add dozens of titles at once, and the save button is below
this list, so more than 12 start collapsed in a native `<details>`. It needs no
script, and boxes inside a closed one are still submitted. It opens by itself when
a refused submission comes back with titles selected. A box with its own scrollbar
was rejected: on a phone it catches the drag meant for the page.

"Select all" is one button that becomes "Unselect all", inside the collapsed part
so it is only pressed with the list in view. It ticks boxes and nothing else, so
Save stays the one thing that changes the wall. The script listens on the document,
because the form is also loaded into the gallery's settings tray.

## Risks / Trade-offs

- [A wall that is already running can still show a just-hidden title] → The
  display holds up to about 35 queued posters at 8 seconds each, and its browser
  may have some cached. The worst case is about five minutes. Reloading the page
  is immediate. Documented rather than fixed.
- [The database is deleted but the posters are kept] → Until the next import,
  nothing links files to Plex items, so hidden titles can appear. The documented
  reset deletes both, which leaves the wall empty until the import that restores
  the link.
- [Plex matched two different films to the same TMDB id] → Hiding one hides both.
  Both cards show it and either can undo it. Correcting the match in Plex and
  importing fixes the cause.
- [A title is later removed from Plex] → Its entry stays in Settings until
  cleared. It is kept on purpose, so the choice survives a re-add.
- [Hide all from wall is the longest label on a card] → Check it at the narrowest
  desktop column before shipping.

## Migration Plan

No migration. The file is created by the first hide. Rolling back to an earlier
version leaves the file unread, so everything shows again, and upgrading again
restores the choices.
