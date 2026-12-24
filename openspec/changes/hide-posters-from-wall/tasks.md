# Tasks

## 1. Keep the hidden list

- [x] 1.1 Add the hidden-title value object and store in `App\Poster\Wall`, writing `wall-hidden.json` in the data directory: owner-only, temp file and rename, a lock around read-change-write, a write failure reported to the caller, and a damaged file logged and set aside before the next write. Register it in `src/bootstrap.php`. Unit tests cover add, remove, reload, two store instances writing in turn, a damaged file, and an unwritable directory; verify they pass.
- [x] 1.2 Add the service that answers whether an identity (type, rating key, TMDB id) is hidden, and hides or shows a list of them. Unit tests cover a rating key match, a TMDB match under another key, a movie and show sharing a TMDB id, no TMDB id, and showing one copy clearing every match; verify they pass.
- [x] 1.3 Update `README.md`: the reset FAQ says hidden titles are kept (with their file), and deleting only the database keeps them. Verify by reading it, with no em dashes in new text.

## 2. Leave hidden titles off the wall

- [x] 2.1 Add the rating key and TMDB id to `PosterFacts` and `factsForCategory`, in the same single query. Verify with `PlexItemRepositoryTest` and `composer stan`.
- [x] 2.2 Filter `PosterWallService::randomPosters` before the shuffle and cut, with no database read when nothing is hidden. Unit tests: a hidden title never appears, a batch is still full, and unlinked posters still appear; verify they pass.
- [x] 2.3 Refuse a hidden title in `PosterImageController::wall`. Functional tests in `PosterWallTest`: 404 without a session for a hidden poster, 200 for every address the batch returns, and the gallery's address still serves the hidden one when signed in; verify they pass.
- [x] 2.4 Add a rating key to `PlexSession`, read in `HttpPlexClient` from `ratingKey` (movie) and `grandparentRatingKey` (episode), and skip hidden titles in `NowPlayingService`. Tests: parsing both, hidden movie, episode of a hidden show, a second visible stream kept, an item never imported matched by rating key, and Live TV always kept; verify they pass.
- [x] 2.5 Reword the empty message in `wall.html.twig` so it is true both when nothing is imported and when everything is hidden. Verify with a functional test.
- [x] 2.6 Update `README.md`'s Poster Wall and security sections: what hiding covers, that importing is unaffected, that a running wall can take about five minutes to catch up unless reloaded, and that hidden posters are not served publicly. Verify by reading them.

## 3. Hide and show from the gallery

- [x] 3.1 Add `POST /library/{category}/wall`, taking a filename and an explicit wanted state: one title for Movies and TV Shows, every recorded movie for Collections, refused for TV Seasons, unlinked posters and collections with no recorded movies. Success and failure flash messages. Functional tests cover each, plus no session and no CSRF token; verify they pass.
- [x] 3.2 Pass hidden state to the gallery from the facts already read, reading Movies as well in the Collections view. Tests count the reads: All and the other views unchanged, Collections two; verify they pass.
- [x] 3.3 Add two glyphs to `_icons.html.twig` and the action to `gallery_results.html.twig` as one button whose contents change, gated on the mapping rather than the live connection. Tests: label by state, offered and not offered per category, and the collection label only reading Show all when every movie is hidden; verify they pass.
- [x] 3.4 Update the linked action count from six to seven in `GalleryTest::testTheActionStackDidNotGrow` and the comments in `public/assets/app.css`, with no CSS value changed. Verify the test passes and the CSS diff is comments only.
- [x] 3.5 Add `data-refresh="wall"` to `gallery.js`: on success, update label, icon and wanted state in place on matching cards, leaving the grid, scroll and focus alone; on failure, change nothing and show the message. Add an asset test that pins this kind and that it does not reload the grid; verify it passes.
- [x] 3.6 Add hiding and showing to the README feature list, and a manual check to `docs/testing.md`. Verify by following the check as written.

## 4. Review in Settings

- [x] 4.1 Add the Poster Wall section to `settings.html.twig` and handle it in `SettingsController`: submit only the titles to show again, apply them only when the submission is valid, and report a failed write. Functional tests cover each scenario in the settings delta; verify they pass.
- [x] 4.2 Mention the list in the README's Poster Wall section. Verify by reading it.
- [x] 4.3 List hidden titles one per row, and start a list of more than 12 collapsed behind its count, open when a refused submission has titles selected. Functional tests cover 12, 13 and a refused submission; check the look in a browser on desktop and phone. Update the README and `docs/testing.md`.
  - Result, 2026-12-24, headless Chromium with made-up titles: 8 titles stacked and open, 60 collapsed to one line with Save just below, and 60 open, all at 1000px and 390px. Long titles wrap and nothing overflows.
- [x] 4.4 Add a "Select all" button that becomes "Unselect all" to the hidden list when it holds more than one title, worked from `app.js` with a listener on the document so it also works in the settings tray. Functional tests cover when it is offered and its label after a refused submission; check in a browser that it ticks, clears, follows boxes ticked by hand, and submits every title. Update the README and `docs/testing.md`.
  - Result, 2026-12-24, headless Chromium with 60 made-up titles: one press ticked and would submit all 60, unticking one by hand brought back Select all, ticking it again gave Unselect all, and a second press cleared them. No other checkbox on the form moved, and it still worked after the form was replaced in the page, as the tray does. Not checked in the real tray.
- [x] 4.5 Say in the empty message that a collection's poster can hide all of its movies at once. A functional test covers it; verify it passes.

## 5. Integration checks

- [x] 5.1 Add a functional test that hides a title, imports with a rename, and imports again after deleting the database, asserting it is imported normally and stays hidden each time. Verify it passes and that `git diff --stat src/Plex/Import` is empty.
- [x] 5.2 In a browser, check the narrowest desktop column shows all seven actions with "Hide all from wall" unclipped; hiding from the phone tray after scrolling keeps the place; keyboard focus stays on the button; and `/wall` drops a hidden title from the slideshow and from Now Playing. Record the result.
  - Result, 2026-12-24, headless Chromium 158 against a local copy with made-up posters and a stand-in for Plex: all passed. Narrowest column 200px (917px window): seven actions of 34px each, no scrolling, nothing clipped. Phone tray at 390px after three batches: same 72 cards, same scroll offset, and the reopened tray says Show on wall. Focus stayed on the button after Enter. `/wall` left out both copies of the hidden film and kept the slideshow while it streamed. Also checked: eight presses at once all stored, and a failed write changed no label. Not checked on a real phone or a real Plex stream.
- [x] 5.3 Run `composer test`, `composer stan`, `composer cs` and `openspec validate hide-posters-from-wall`, and verify all pass. Confirm whether `CLAUDE.md` or `docs/configuration.md` needs a change.

## Workflow follow-up

- Ship with `/shipit`; validate the `:dev` image before archiving.
- Reply on GitHub issue #114 once released.
