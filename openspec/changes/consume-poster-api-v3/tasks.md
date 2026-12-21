# Tasks

## 1. Read the new data

Do not push group 1 without group 2 and task 3.2. On its own it would show Mediux posters without their creators (design Decision 1).

- [x] 1.1 Add an optional `creator` to `PosterCandidate`, read it in `MarqueeApiPosterSource::candidates()`, and explain in the docblock how it differs from `page` and `attributionRequired`. Verify with unit tests for a candidate with a creator, without one, with a non-text value, and with a creator but no `page`.
- [x] 1.2 Change `MarqueeApiPosterSource::PATH` to v3, send `limit=500` on every search, and update the class docblock. Verify by updating `MarqueeApiPosterSourceTest` to expect the v3 address and the limit for all four media types.
- [x] 1.3 Add `creator` to the poster data in `ChangePosterController`, leaving `source` out as now. Verify in `ChangePosterTest`, including a creator from an unrecognized service.

## 2. Show it

- [x] 2.1 Show "By {creator}" under each poster in the Find Posters grid in `gallery.html.twig`, only when `poster.creator` is set, wrapping long names. Verify with a test in `PosterCreditLinkTest` that the condition is `poster.creator` alone and the name is visible text, not a tooltip. Add `mediux` to that file's list of service names the page must not contain.
- [x] 2.2 Pass the creator to `openPreview()`, clear it in `closePreview()`, and show "Poster by {creator}" in the preview bar, outside the part that the confirm step swaps out. Verify with a test that it does not depend on `preview.page`, and in a browser that the name adds no movement when the confirm step opens. (The image already shifts 22px there, with or without a name. That is not part of this change.)
- [x] 2.3 Make a grid cell try `poster.url` once when its small image fails and the two differ. Verify with a test on the markup, and in a browser by blocking `*.avif` requests: the full images should appear, and with both blocked the shimmer should stop.
- [x] 2.4 Add a rule to `CLAUDE.md` beside the `page` / `attribution_required` one: any new place that shows a candidate must show its creator, based only on the name being present. Verify that it matches the final markup.

## 3. Name Mediux

- [x] 3.1 Move `mediux.svg` from this change folder to `public/assets/providers/mediux.svg`. It is the mark the owner supplied, made white (its original color setting turns black inside an `<img>`) and trimmed of the empty space above and below. Verify by adding it to `testProviderLogoAssetsExist`.
- [x] 3.2 Add `Mediux = 'mediux'` as the last case in `PosterProvider`, labeled "Mediux". Verify by updating `PosterProviderTest` and `PosterSearchResultSectionsTest` for the new order, replacing `mediux` with an invented name wherever those tests need an unknown service.
- [x] 3.3 Add Mediux last in `_attribution.html.twig`, linking to `https://mediux.io/`, and replace the comment saying it is deliberately absent. Verify in `ApplicationShellTest` by adding it to `PROVIDERS` and removing the assertion that it is not credited.
- [x] 3.4 Limit `GalleryTest`'s "does not contain Mediux" assertion to the Image URL field, because the footer now names it on every page. Verify that it still fails if the old label comes back.
- [x] 3.5 Size the logo in `app.css`, starting from 18px high on desktop and 15px on a phone (it is 85 by 37), and correct the comments that describe a four-logo row. Verify by eye in the page footer and in the phone tray at 320px, 375px and 430px.

## 4. Docs

- [x] 4.1 Update the README's Find Posters answers: list Mediux, say what it is good for, explain the creator's name, and say that a very large poster may need a higher file size limit, using that setting's on-screen name. Verify by searching the README for every place that lists the services.
- [x] 4.2 Update the Find Posters section of `docs/testing.md`: v3, the five-section order, a Mediux check for each media type, creators' names in the grid and preview, and *Dune* (2021) as the check that no service is cut off. Verify by following it in 5.2.
- [x] 4.3 Update the poster API paragraph and the capability map in `openspec/config.yaml`. Verify that nothing there still says v2 or lists only four services.

## 5. Check the whole thing

- [x] 5.1 Run `composer test`, `composer stan` and `composer cs`. All three must pass.
- [x] 5.2 Run Marquee against the live service and search a movie, a show, a season and a collection. Every Mediux poster names its creator in the grid and the preview, *Dune* (2021) has TMDB, TVDB, fanart.tv and Mediux sections, and there is no "Other" section.
- [ ] 5.3 On the `:dev` image, apply a Mediux poster to a linked item, and confirm that it appears in Plex and is locked. (Saving one in Marquee was checked locally with an unlinked poster.)

## Workflow follow-up

- When archiving, also correct the Purpose section of `openspec/specs/poster-sources/spec.md`. It lists only three services, and a change's specs cannot edit a Purpose.
- After release, update the two lists of services on the Marquee website, in the `Marquee-Site` repository.
