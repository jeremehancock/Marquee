# Design

## Context

Mediux gives no TMDB id for a collection, so `MatchingSet` finds collections through their films: every Plex collection holding at least one matched film is offered the set's collection poster. `startsSelected()` then ticks only those whose name agrees.

The archived change `2026-12-22-apply-matching-poster-sets` (Decision 3) chose to list the others unticked, so that someone who renamed a collection would still find it. In use, that also lists every genre, actor and favorites collection that shares a film. This change keeps the reason for that decision and removes the side effect.

## Goals / Non-Goals

**Goals:** stop offering mixed collections; keep offering renamed ones.

**Non-Goals:** changing what starts ticked, how names are compared, or how films, shows and seasons are matched.

## Decisions

### Decision 1: Offer a collection by name, or by how much of it the set covers

In `review()`, a collection found through its films is offered when its name agrees with a collection entry in the set, or when more than half of its films are matched.

- The films it holds are the movies returned by `PlexItemRepository::findBySetKey()` for its rating key. That read also returns the collection's own record, so other media types must be filtered out.
- A film counts as matched when it is in `$matched`, compared by rating key. That includes a starting film with no TMDB id, because the user opened the set for it.
- Every recorded film counts toward the total, including one with no TMDB id or no poster file. When in doubt, this leaves a collection out.
- Exactly half is not enough. A two-film mix that shares one film is not a renamed collection.

| Plex collection | Films matched | Name agrees | Result |
| --- | --- | --- | --- |
| Austin Powers | 3 of 3 | Yes | Listed, ticked |
| Austin Powers Trilogy | 3 of 3 | No | Listed, unticked |
| Will Ferrell | 2 of 12 | No | Not listed |
| The Matrix, set covers one film | 1 of 4 | Yes | Listed, ticked |

*Alternative:* go by name alone. Rejected, because a renamed collection would never be offered from one of its films, with nothing to say why.

*Alternative:* require every film to be matched. Rejected, because one film the set lacks, such as a new sequel, would hide a renamed collection.

### Decision 2: The starting collection is unaffected

A collection the user opened the set from is paired with the previewed poster before collections are looked up, so it never reaches this rule. If the previewed poster is no longer in the set, it is not paired first. The rule must therefore let the starting collection through explicitly.

### Decision 3: Nothing is shown for a collection left out

It is not added to "Not in this set", which lists items that belong with the set. `relatedTo()` already ignores collections whose names do not agree.

## Risks / Trade-offs

- **A small mix made mostly of the set's films is still listed**, such as a two-film collection holding only two Austin Powers films. It starts unticked, as today.
- **A renamed collection is left out when the set covers half of it or less.** The user can still open the set from the collection itself. The README says so.
- **The count depends on the last import.** A film added to a collection in Plex since then is not counted until the next one.
- **One more read per collection whose name does not agree.** These are few, and it is a local SQLite query.
