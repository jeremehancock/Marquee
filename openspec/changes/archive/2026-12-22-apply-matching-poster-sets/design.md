# Design

## Context

Find Posters results come from tvtime.dev and are applied one at a time through `POST /library/{category}/change/url`. Applying whole Mediux sets was left out of `2026-12-21-consume-poster-api-v3` on purpose. This change adds it.

It depends on the tvtime.dev change `add-mediux-sets-endpoint`. The contract it plans:

- A poster from `/marquee/api/v3/posters` may carry `"set": {"id": 53527, "type": "collection"}`. `type` is `movie`, `show` or `collection`.
- `GET /marquee/api/v3/sets?id=53527&type=collection` returns:

```json
{
  "success": true,
  "query": { "id": 53527, "type": "collection" },
  "set": { "id": 53527, "type": "collection", "title": "Clean Version Set",
           "creator": "willtong93", "page": "https://mediux.io/sets/53527" },
  "items": [
    { "type": "collection", "title": "The Matrix Collection", "poster": { } },
    { "type": "movie", "tmdb_id": 603, "title": "The Matrix", "year": 1999, "poster": { } },
    { "type": "season", "tmdb_id": 1396, "season": 0, "title": "Breaking Bad", "poster": { } }
  ],
  "total": 3
}
```

(One real set never mixes films and seasons. Both are shown for their shape.) A season's `tmdb_id` and `title` are its show's. `poster` has the same fields as in a search. `code: "partial"` means some items could not be identified. Failures are 404 `no_match`, 429 `rate_limited` and 503 `upstream_unavailable`. **Check this against the deployed endpoint before starting (task 1.1).**

What Marquee already records for each item (`plex_items`): its type, TMDB id (a season's is its show's), season number, library, and `set_keys`, the Plex collections or show it belongs to. A collection has no usable TMDB id.

## Goals / Non-Goals

**Goals:**

- Give a show or film collection a matching set in one pass, with nothing changed before the user has seen it.
- Never put a poster on the wrong item.
- One bad poster or a Plex hiccup does not lose the rest.
- No new way to apply a poster that skips the creator's name or the existing image checks.

**Non-Goals:**

- Remembering which set was used, or following a set's later changes. This would need lasting storage, and the database is specified as safe to delete.
- Applying sets automatically to new media.
- One-click undo. **Plex Posters** can usually bring back an earlier poster.
- Browsing sets or creators, or sets from other services.
- Backdrops, logos and title cards.
- Mixing sets in one review.

## Decisions

### Decision 1: Start from a previewed poster

The set is reached from a poster the user is already looking at. That poster shows the style, and no new page or search is needed. The button shows whenever the candidate carries a `set`, never because of which service sent it.

One exception, decided after trying it: a set of type `movie` only ever holds one film's poster, so opening it showed the poster the user was already looking at. The server leaves such a set out of the search results unless the library has another copy of the film. Small show and collection sets still show the button, because finding out their size would take a request for every preview.

The set is requested only when the button is pressed. Asking on every preview would send Mediux requests nobody needed. The cost is that the review sometimes opens to find that nothing else in the library is covered, and it has to say so plainly.

### Decision 2: Match on the server, by identifier

`GET /library/{category}/matching-set?filename=…&id=…&type=…&url=…` fetches the set and returns the rows to show. `url` is the poster being previewed.

| Set item | Library items it matches |
| --- | --- |
| Film | Every movie with that TMDB id |
| Show | Every show with that TMDB id |
| Season | Every season with that show's TMDB id and that season number |
| Collection | Collections that hold at least one film the set matched |

- **Never by title.** An item without a recorded TMDB id is not matched. The one exception is the item the user started from: they opened this poster for it, so it is paired with the set entry whose poster `url` they were previewing. This covers an item that was found by title because Plex has no match for it.
- **Every copy is offered.** The same film in an HD and a 4K library gives two rows, each naming its library.
- **Excluded libraries are left out,** using `LibraryExclusions`. Their items can still be in the database, waiting on the Orphans screen, and an excluded library is meant to be invisible.
- Items whose poster file is missing are left out.

The matching belongs in its own service (for example `App\Poster\Source\MatchingSet`), not in the controller. It needs no new database column: `PlexItemRepository` gains reads by TMDB id and by set key.

### Decision 3: A collection is ticked only when its name agrees

A user's "Sci-Fi Favorites" collection may hold The Matrix. It is linked to the set by that film, but should not become "The Matrix Collection".

So collections are found through their films, and ticked only when the names match, ignoring case, punctuation and a trailing "Collection". Others are listed unticked, so a renamed collection is still one tap away. The item the user started from is always ticked.

*Alternative:* leave non-matching collections out. Rejected, because a user who renamed theirs would not know why it was missing.

### Decision 4: The review is the confirmation

The review shows each current poster beside its replacement, so the user sees exactly what will change. Pressing **Change 6 posters** then applies them, with no further question. The count in the button says how much is about to happen. This keeps the rule that a poster is seen before it is applied. The one-poster preview keeps its two steps.

Items the user has but the set does not cover are listed under "Not in this set", so a season without a poster is a known gap and not a surprise. For a show set, those are the show's other seasons in the library. For a collection set, they are the other films in a collection whose name matches. They have no controls.

### Decision 5: The browser applies them one at a time, through the existing address

Each ticked row is sent to `POST /library/{category}/change/url`, waiting for one to finish before the next.

- One request for everything could run for minutes, past the web server's and proxies' time limits, with nothing to show meanwhile.
- One at a time is gentle on Plex and Mediux, and each result can be shown as it arrives.
- `ChangePosterService::changeFromUrl()` stays the only code that fetches these addresses, so the public-address check, file checks, upload, lock and Kometa label handling all apply unchanged. No second caller of `PosterUrlFetcher` is added.

Today that address replies with a redirect to the gallery, and the page reads the message out of the returned HTML. For a set that would draw the whole gallery once per poster. So when a request asks for JSON (`Accept: application/json`), it returns `{ "status": "changed" | "not_sent" | "failed", "message": "…" }` and queues no on-screen message. Other requests behave as they do now.

`not_sent` is the existing "stored, but could not be sent to Plex" result. It counts as needing attention, not as success.

*Alternative:* a background queue on the server, as AURA has. Rejected: it needs a worker process and stored jobs, for work that takes a minute or two.

### Decision 6: Stopping, closing and retrying

While posters are being changed:

- **Stop** finishes the poster in progress and starts no more. What is done stays done.
- Closing by Escape, the close button or the backdrop is ignored, because work would continue unseen.
- Leaving the page ends it after the current poster. The text asks the user to keep it open, as the one-poster overlay does.

Afterwards the review stays open with each row's result and a summary, such as "5 changed, 1 failed". **Retry failed** resends only the rows marked failed. A `not_sent` row is not retried this way: its poster is already stored, and **Send to Plex** is the right action.

Closing it after anything was changed also closes the preview and the change dialog, as a single change does. If nothing was changed, it goes back to the preview.

Changed cards are updated with `refreshCard()`, as they are now. Whole-gallery refresh is done at most once, at the end, if any changed card was not on screen.

### Decision 7: A dialog stacked above the preview

The review opens over the preview, and closing it returns there. It uses `.modal`, so it is a dialog on desktop and a tray on a phone, and the category swipe already refuses `.modal`.

Points that are easy to miss:

- `role="dialog"` and `tabindex="-1"` on the panel, or the focus manager will not see it.
- `.modal` sits at 55 and the preview at 60, so this one needs a step above the preview. Update the ladder comment in `app.css` and the test that repeats it.
- The preview and the change dialog both listen for Escape on the window. Each must ignore it while the review is open, as the change dialog already does for the preview.
- Every control switched off during the work uses `aria-disabled` **and** a guard in its action, including the checkboxes, which would otherwise still toggle.
- Results are announced to screen readers through a live region, one summary message at a time.

Each poster in the review is a button that opens it full screen, added after the owner tried it: the thumbnails are too small to judge a poster by. It is its own overlay one step higher (70), because the preview is still open underneath and holds the poster the user came from. It only shows a poster, so there is still no third place to apply one from. The row is no longer one big label, so pressing a poster cannot untick it.

"View matching set" and "Matching set" are sentence case. They describe an action and a view, like "Related posters", and are not among the named surfaces in `CLAUDE.md`.

### Decision 8: The creator is named at the top, always visible

The whole set has one creator, so "Posters by willtong93" is shown once in the part of the review that does not scroll, as text that wraps, with the set's "View on Mediux" link beside it when it has a `page`. It depends only on the name being present.

`CLAUDE.md` says the preview is the only way to apply a candidate. That rule becomes: the preview and the set review are the only two, and both name the creator.

### Decision 9: Fix the TMDB id correction first

`ChangePosterController::correctStaleTmdbId()` rebuilds the item's record without `parentTitle` and `setKeys`, which were added after it was written. Saving that record blanks both. The item then drops out of Related Posters, and out of matching, until the next import.

Replace the rebuild with a repository method that updates only the id, so a field added later cannot be forgotten again.

## Risks / Trade-offs

- **Larger mistakes are possible in one press.** → Current and new are shown side by side, the count is in the button, and doubtful collections start unticked.
- **Many large images.** A set's posters are often 2 to 5 MB each. → The review uses the small images, with the existing one-time fallback to the full-size one. Applying goes one at a time.
- **Posters over the upload limit fail.** Marquee's default limit is 5 MB and the largest seen was 4.7 MB. → That row fails with the existing message and the rest continue.
- **The set answer can take over 20 seconds for a very large collection.** → Show progress while loading, and keep the client's 30-second limit.
- **The set may have changed since the search.** → The review shows what the set holds now. If the previewed poster is gone, the starting item is matched by its TMDB id or left out.
- **Older imports may lack a TMDB id.** → Those items are not offered. The README explains that a fresh import fills it in.

## Migration Plan

Deploy the tvtime.dev change first. Marquee can then ship normally. Nothing is stored, so rolling back is releasing the previous version.

## Open Questions

For the owner, when reviewing. Each has a default that the specs already describe:

1. Is one press on **Change 6 posters** enough (Decision 4), or should it ask once more, like a single poster?
2. Should every copy of a film start ticked (Decision 2), or only those in the library the user started from?
