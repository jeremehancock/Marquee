# Tasks

## 1. Before starting

- [x] 1.1 Confirm `GET https://tvtime.dev/marquee/api/v3/sets` is deployed, and compare a real answer for a show set and a collection set with the contract in design Context. Update this change if they differ.
- [x] 1.2 Owner answers the two open questions in the design. Update the specs if an answer differs from the default.

## 2. Fix the TMDB id correction

- [x] 2.1 Add a `PlexItemRepository` method that updates only an item's TMDB id, and use it in `ChangePosterController::correctStaleTmdbId()`. Verify in `ChangePosterTest` that a corrected item keeps its show or collection links and its show title, with a test that fails on the current code.

## 3. Read sets

- [x] 3.1 Add an optional set (id and type) to `PosterCandidate`, and read it in `MarqueeApiPosterSource::candidates()`. Verify with a valid set, none, an unknown type and a malformed one.
- [x] 3.2 Add fetching a set to the poster source, keeping the API version in one place for both addresses, and reusing the mapping of a poster's fields. Return value objects and an outcome (found, partial, not found, rate limited, unavailable). Verify each outcome with unit tests, and that an item missing its type, poster or creator is skipped.

## 4. Match a set to the library

- [x] 4.1 Add repository reads for items by type and TMDB id, by show id and season number, and by set key. Verify with unit tests, including season 0.
- [x] 4.2 Add the matching service (design Decisions 2 and 3): rows, whether each starts ticked, and the "Not in this set" list. Verify with tests for two copies of a film, Specials, an item with no TMDB id, a starting item found by title, an excluded library, a missing poster file, a matching collection name, "Sci-Fi Favorites", and a set with no other matches.
- [x] 4.3 Add `GET /library/{category}/matching-set` returning the rows, the creator, the set's page and any message as JSON, and never the service's name. Verify in a functional test, including that it needs a signed-in session.

## 5. Report one result as data

- [x] 5.1 Make `POST /library/{category}/change/url` answer in JSON when asked to (design Decision 5), queuing no on-screen message. Verify changed, not sent and failed, and that a request without that header still redirects as before.

## 6. The review screen

Do not push group 6 in parts. The creator's name must exist in every build that can apply a set (design Decision 8).

- [x] 6.1 Pass the set to `openPreview()`, clear it in `closePreview()`, and show **View matching set** in the preview bar when there is one. Verify by test that its condition is the set alone, and in a browser at 320px that the bar's buttons fit.
- [x] 6.2 Add the review dialog: loading and error states, creator, rows with current and new posters, library names, checkboxes, "Not in this set", and the counted button. Verify the creator, dialog and disabled-control rules by extending `PosterCreditLinkTest`, `DialogFocusTest` and `DisabledStateTest`.
- [x] 6.3 Style it, place it above the preview, and update the layer comment and its test. Verify by eye at 320px, 430px and desktop widths, and with reduced motion on.
- [x] 6.4 Apply the ticked rows one at a time with results, Stop, Retry failed and card updates (design Decisions 5 and 6). Verify in a browser: a full run, one forced failure followed by a retry, Stop partway, and a double press on the button starting only one run.
- [x] 6.5 Check Escape and focus: Escape closes only the review, focus returns to **View matching set**, and nothing closes while posters are being changed. Verify by keyboard in a browser, and pin the Escape guards in a test.
- [x] 6.6 Discard the neighbouring categories held for the phone swipe after a single poster is changed, as a matching set does. Verify in a browser that both neighbours are fetched again after the change, and pin it in `TabSwipeTest`.
- [x] 6.7 Tell a set of one poster apart from a set whose other posters are for items not in the library, and show both as plain text. Verify in `MatchingSetTest`.
- [x] 6.8 Leave a film's own set out of the search results unless the library has another copy of the film. Verify in `ChangePosterTest` with no identifier, one copy, a copy with no poster file, and two copies.
- [x] 6.9 Open any poster in the review full screen, above the review, with the creator and source link on new ones. Verify in a browser that ticks are kept, Escape closes only the poster, focus returns to the thumbnail, and it works while posters are being changed; pin it in `DialogFocusTest`, `TrayDismissalTest` and `PosterCreditLinkTest`.
- [x] 6.10 Keep the preview's three buttons on one row on a phone. Verify in a browser at 320, 360, 390 and 430px, and that the two-button and confirm rows are unchanged.
- [x] 6.11 Close the preview and the change dialog along with the review once a set has changed something, and give the review the same button row as the other dialogs. Verify both in a browser, with a run that changes some and a run where all fail, and by comparing the buttons with the confirmation dialog on a phone and a desktop.
- [x] 6.12 Label the way out of the review **Cancel** until posters have been changed and **Close** afterwards, and draw the secondary buttons over a full-screen poster as outlines, as they appear in the dialogs. Verify in a browser on a phone and a desktop, beside the confirmation dialog and the preview.

## 7. Docs

- [x] 7.1 Update the README: the feature list, how to use a matching set, why an item might be missing from it, and that there is no single undo. Verify that the on-screen names match.
- [x] 7.2 Update the creator rule in `CLAUDE.md` to name both places a candidate can be applied. Verify against the final markup.
- [x] 7.3 Update `docs/testing.md` with a show set and a collection set check, and the poster API paragraph and capability map in `openspec/config.yaml`. Verify by following the checks in 8.2.

## 8. Check the whole thing

- [x] 8.1 Run `composer test`, `composer stan` and `composer cs`. All must pass.
- [x] 8.2 Against a real Plex server, apply a set to a show with seasons and to a film collection. Confirm that Plex shows each poster, that each is locked, and that unticked items are unchanged. Choose test titles with the owner first, because this changes real posters.
- [x] 8.3 Owner tries it on `:dev`, on a phone and on a desktop. On the phone, also change one poster in Movies, swipe to All, and check that it shows the new poster.
