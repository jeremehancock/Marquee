# Tasks

## 1. Refuse deleting a linked poster on the server

- [x] 1.1 Add an enum (`App\Poster\PosterDeletion` with `Deleted`, `NotFound`, `Linked`) and change `PosterLibrary::delete` to return it: look up the poster with `PlexItemRepository::findByFilename(category, filename)` first and return `Linked` without touching the file when a mapping exists; otherwise delete the file and return `Deleted`, or `NotFound` when the storage delete fails. Verify with `composer stan`.
- [x] 1.2 Remove the gallery delete's mapping cleanup and `PlexItemRepository::deleteByCategoryAndFilename` (its only caller). Verify `grep -rn deleteByCategoryAndFilename src tests` returns nothing.
- [x] 1.3 Update `PosterController::delete` to flash success for `Deleted`, the existing "That poster could not be deleted." error for `NotFound`, and a distinct error for `Linked` that says the poster is linked to Plex, would come back on the next import, and so can't be deleted from the gallery. Update the class docblock. Verify with `composer stan`.
- [x] 1.4 Rewrite the delete tests in `tests/Unit/Poster/PosterLibraryTest.php`: keep `testDeleteRemovesPoster` (unlinked, returns `Deleted`); replace the two mapping-clearing tests with one asserting a mapped poster returns `Linked` and leaves both its file and its mapping in place; keep the missing-file test asserting `NotFound`. Verify `composer test -- --filter PosterLibraryTest` passes.
- [x] 1.5 In `tests/Functional/GalleryTest.php`, keep `testDeleteRemovesPoster` for an unlinked poster and add a test that POSTing `/library/movies/delete` for a mapped poster leaves the file on disk and flashes the linked-poster message, including when Plex is not configured. Confirm `tests/Functional/CsrfTest.php` still covers the route unchanged. Rewrite `OrphanTest::testGalleryDeleteClearsThePlexMapping`, which pinned the old behaviour, so it asserts the gallery refuses an orphaned poster and the poster stays on the Orphans list. Verify `composer test -- --filter 'GalleryTest|CsrfTest|OrphanTest'` passes.

## 2. Offer Delete only on unlinked posters

- [x] 2.1 In `templates/partials/gallery_results.html.twig`, render the delete form only when `not poster_facts.mapped` (not `is_linked`, which also depends on the Plex connection), and update the surrounding comments that describe Delete. Verify by rendering the gallery with one mapped and one unmapped poster: only the unmapped card has `action=".../delete"`.
- [x] 2.2 Update the gallery tests that assumed Delete on a mapped card: `testPlexActionsConfirmBeforeTheyOverwrite` (expects two confirmed actions on the linked card, and moves its "Delete carries no `data-confirm-title`" check to an unmapped card), the `data-refresh` test that asserts Delete declares none (assert it on an unmapped card), and `testOneTitleFeedsEveryPlaceThePosterIsNamed` (drop the delete wording from the mapped case and assert the confirmation on an unmapped poster uses its caption). Keep `testAllViewActionsTargetOwnCategory` (its posters are unmapped). Add a test that a mapped card's markup has no delete form, which also covers the touch tray because it clones that markup. Verify `composer test -- --filter GalleryTest` passes.
- [x] 2.3 Correct the linked poster's action count from seven to six without changing the grid: update `testTheActionStackDidNotGrow` (expects six) and its docblock, and the comments in `public/assets/app.css` (around lines 1627 and 2036) that call the tallest stack seven actions, keeping every CSS value as it is. Verify `composer test -- --filter GalleryTest` passes and `git diff public/assets/app.css` touches comments only.

## 3. Documentation

- [x] 3.1 Update `README.md`: the feature list at line 50 says Delete applies to posters not linked to Plex, and the orphan FAQ (around line 471) no longer states that every poster stays linked to its Plex item. Say instead that a linked poster can't be deleted from the gallery because the next import would bring it back, and that one whose media left Plex is removed from Orphans. Verify by reading both passages and checking there are no em dashes in the new text.
- [x] 3.2 Update step 11 of the swipe checklist in `docs/testing.md` (around line 339) so it no longer tells the tester to delete an arbitrary poster: use an import or an orphan delete. Verify by rereading the step.
- [x] 3.3 Check `CLAUDE.md` and the rest of `docs/` for anything this makes stale, and record in the commit that nothing else needed changing if so. Verify with `grep -rn -i "delete" README.md docs CLAUDE.md`.

## 4. Gates

- [x] 4.1 Run `composer test`, `composer stan` and `composer cs` and verify all three pass.
- [x] 4.2 Run `openspec validate restrict-poster-delete-to-unlinked` and verify it reports the change as valid.

## Workflow follow-up

- Ship with `/shipit`; validate the `:dev` image (a linked poster shows no Delete at desktop and phone widths; an unlinked poster still deletes) before archiving.
