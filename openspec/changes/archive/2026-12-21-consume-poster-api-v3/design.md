# Design

## Context

See proposal.md for why. `MarqueeApiPosterSource::PATH` is the only place the API version appears, and section order comes from `PosterProvider`'s declaration order. The page is handed labeled sections and never learns which service a poster came from.

Checked against the live v3 service on 2026-12-21:

| Check | Result |
| --- | --- |
| The Matrix (movie), Breaking Bad season 2, Matrix Collection | `mediux: ok`, with 13, 11 and 15 posters |
| Fields on a Mediux poster | `url`, `thumb`, `source`, `creator`, `width`, `height`, `language`, usually `page`. Never `score` or `attribution_required` |
| Missing `page` | 1 of the 40 *Dune* posters. It still had a creator |
| Small images | AVIF, about 12 KB |
| Full-size images | 0.5 to 4.7 MB across 39 posters |

How the default limit of 200 affects popular titles:

| Title | Limit 200 | Limit 500 |
| --- | --- | --- |
| *Dune* (2021), 350 posters | TMDB 169, Mediux 31, **no TVDB or fanart.tv** | TMDB 219, TVDB 52, fanart.tv 39, Mediux 40 |
| *Game of Thrones*, 416 posters | TMDB 150, TVDB 25, Mediux 25, **no fanart.tv or TVmaze** | TMDB 183, TVDB 121, fanart.tv 40, TVmaze 45, Mediux 27 |

v2 has the same problem today: *Dune* already loses fanart.tv, and *Game of Thrones* loses fanart.tv and TVmaze.

## Goals / Non-Goals

**Goals:**

- No released version lets a Mediux poster be applied without naming its creator first.
- Adding the next service stays a server-side change, with no service named in the page.

**Non-Goals:**

- Talking to Mediux directly. The search service handles its caching and rate limits.
- Browsing or applying whole Mediux sets, or showing any artwork but posters.
- Keeping the creator's name after a poster is applied (Decision 3).
- Raising the default file size limit (see Risks).

## Decisions

### Decision 1: The creator's name ships in the same commit as the switch to v3

Changing the path alone would show Mediux posters under "Other" with no name, which breaks Mediux's rule. `:dev` is published on every push, so this must not exist even between two pushes.

### Decision 2: `creator` is a third fact, separate from `page` and `attribution_required`

- `page` is where a poster came from. Showing it is our choice.
- `attribution_required` means a license requires the **link**.
- `creator` means a **name** has to be shown.

Mediux posters are not marked `attribution_required`, and some have no `page`, so neither can trigger the name. The condition is `poster.creator` alone. The name is its own element, not part of the link's text, because it has to appear when there is no link.

*Alternative:* put the name in the corner badge's tooltip. Rejected, because touch users never see tooltips.

### Decision 3: The name is shown while choosing, not after applying

Once applied, a poster becomes the user's own library artwork, in Marquee and in Plex. Marquee already treats TVmaze's required link this way. Crediting applied posters would mean storing a creator for each poster, clearing it whenever the poster changes by any route (including imports), and finding room on the gallery cards and Poster Wall.

This is a reading of Mediux's rule ("wherever you show a creator's artwork"), not something Mediux has confirmed. The owner should confirm it when reviewing. If Mediux wants more, that is a separate change to `poster-library` and `poster-wall`.

### Decision 4: The name is in the preview, not the grid

The preview shows "Poster by Ikonok" on the same line as the "View on Mediux" link, so the bar is no taller than before and the poster keeps its size. It is the only way to apply a poster, so nobody can use one without seeing who made it.

The first build also put "By Ikonok" under each poster in the grid. The owner tried it on `:dev` and decided that the preview is enough.

*Trade-off:* Mediux's rule says to show the name "wherever you show a creator's artwork", and read strictly that includes the grid. This is the owner's reading of it. If Mediux asks for more, the name is already in the page's data, so putting it back is a caption and a style rule.

The name wraps instead of being shortened with "…", because a shortened name would need a tooltip to complete it. It is set with `x-text`, which treats it as plain text, so a username cannot inject markup.

### Decision 5: Mediux goes last

Existing sections stay where users have learned to find them, and the footer credit already has to match this order.

*Alternative:* put it higher, since it may be what many users want most. Easy to change later: move one enum case and one footer entry.

### Decision 6: Always send `limit=500`

500 is the service's maximum, and it lowers larger values to that rather than rejecting them. The largest response measured was 107 KB, up from 53 KB. Small images load only as they scroll into view, so a longer list does not download more pictures up front.

### Decision 7: Fall back to the full image once, in the grid cell

The cell already tracks its own load state. On an error it switches from `thumb` to `url` if they differ and it has not tried yet. Otherwise it stops the placeholder, as it does now. This also covers a small image that has gone missing.

*Trade-off:* an old browser downloads megabytes per visible Mediux poster. Only visible ones load, and the alternative is a blank cell.

## Risks / Trade-offs

- **A large Mediux poster may exceed the file size limit.** Mediux allows 20 MB and Marquee's default limit is 5 MB. Everything sampled fit, the largest at 4.7 MB. → The user already gets a message stating the limit, which they can raise in Settings. The README will say so.
- **A Mediux outage marks results as incomplete.** The service reports a partial result, and Marquee shows its existing notice above the other posters. → Accepted, since it is accurate.
- **Five logos may not fit the phone tray's row.** → The row already wraps. Check it at 320px and at wider phone sizes, and update the CSS comment that describes the four-logo layout.
- **Tests that use `mediux` as an unknown service would start testing the wrong thing.** → Replace it with an invented name that cannot become real.

## Migration Plan

Nothing is stored, so nothing migrates. To roll back, release a version that uses v2 again. v2 stays online. The other parts of this change do nothing without v3 data, except the limit, which v2 also accepts.
