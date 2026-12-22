# Tasks

## 1. Choose which collections are offered

- [x] 1.1 In `MatchingSet::review()`, offer a collection found through its films only when its name agrees, more than half of its films are matched, or the user started from it (design Decisions 1 and 2). Update the comments on `collectionsHolding()`, `positionForCollection()` and `startsSelected()` where they describe the old rule. Verify with the tests in 1.2.
- [x] 1.2 Extend `MatchingSetTest`: a mix sharing a minority of films is neither offered nor listed as not covered; a renamed collection is offered unticked; exactly half is not offered; a collection whose name agrees is offered and ticked when the set covers few of its films; a film with no TMDB id counts toward the total; a starting collection is kept when its previewed poster is gone from the set but the set still has a collection poster and matches one of its films. Update `testACollectionIsSelectedOnlyWhenItsNameAgrees`, whose "Sci-Fi Favorites" holds one matched film of two and is no longer offered. Verify that the minority and exactly-half tests fail on the current code.

## 2. Docs

- [x] 2.1 Update both matching set answers in `README.md`: when a differently named collection is listed, that it starts unticked, and that opening the set from the collection itself always includes it. Verify against the spec.
- [x] 2.2 In `docs/testing.md`, replace the "A differently named collection holding one of the films" check with two: a mixed collection is not listed, and a renamed one is listed but not ticked. Verify by following them in 3.2.

## 3. Check the whole thing

- [x] 3.1 Run `composer test`, `composer stan` and `composer cs`. All must pass.
- [ ] 3.2 Owner opens the Austin Powers and Ready or Not sets on `:dev`. The Will Ferrell and Horror collections are not listed, and the sets' own films and collections still are. Nothing needs to be applied.
