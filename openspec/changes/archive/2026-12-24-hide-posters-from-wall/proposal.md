# Proposal

## Why

The Poster Wall shows every movie and TV show in the library, with no way to keep
one off it short of excluding its whole library from Marquee. Someone running
the wall on a TV wants to choose what is on display without giving up managing
that title's poster (GitHub issue #114).

## What Changes

- A linked Movie or TV Show poster gains a **Hide from wall** action, which
  becomes **Show on wall** once it is hidden. It takes effect in one press, with
  no confirmation, because it is undone by the same button.
- A Collection poster whose movies Marquee knows gains **Hide all from wall** /
  **Show all on wall**, which does the same for each of its movies in one press.
  Each movie can still be put back by itself.
- A hidden title is left out of the random slideshow **and** out of Now Playing:
  if it is the only thing streaming, the slideshow carries on.
- The wall's public image address refuses a hidden title's poster.
- Settings gains a **Poster Wall** section listing what is hidden, where any of
  it can be put back.
- Hiding survives re-imports, renamed titles, and deleting the database, and
  where a TMDB id is known it survives the item being re-added to Plex.
- Nothing about importing changes. A hidden title is imported, auto-imported,
  listed, searched, edited and sent to Plex as before.

Not included:

- **Blocking a title from being imported.** Declined on the issue; the requester
  confirmed the wall is what they need.
- **A hide button on the wall itself.** The wall needs no sign-in, so a button
  there would let anyone who can reach it change the library.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `poster-wall`: hidden titles are left out of the slideshow, Now Playing and
  the public image address; what identifies a hidden title; the empty message
  covers a library whose posters are all hidden.
- `poster-library`: the new card actions, and the requirements that list or
  count a card's actions or its reads.
- `settings`: a list of hidden titles that can be put back.
- `application-shell`: the hidden list is admitted as a third thing Marquee
  keeps that Plex cannot rebuild.

## Impact

- New: a store for the hidden list (`/config/data/wall-hidden.json`), a service
  that answers "is this hidden?", and one POST route.
- Changed: `PosterWallService`, `NowPlayingService`, `PosterImageController`,
  `HttpPlexClient` and `PlexSession` (read the playing item's Plex id),
  `PosterFacts`, `PlexItemRepository`, `GalleryController`,
  `SettingsController`, the gallery and settings templates, `gallery.js`,
  `wall.html.twig`, and the icon set.
- Docs: `README.md` (Poster Wall, security, token/reset FAQs) and
  `docs/testing.md`.
- No change to import, auto-import, orphans or export, and no database change.
