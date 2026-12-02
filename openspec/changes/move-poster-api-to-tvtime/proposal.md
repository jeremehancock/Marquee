# Proposal

## Why

The poster search service behind Find Posters moved from posteria.app to
tvtime.dev so the posteria.app domain can be retired and allowed to lapse.
posteria.app now redirects `/marquee/...` to tvtime.dev, which keeps existing
installs working for now, but that redirect ends when the domain does. New
releases should call tvtime.dev directly, and the documentation should name the
service where it now lives.

The move also dropped the service's optional access key (`POSTERIA_API_KEY`).
Marquee never sent one, so nothing changes on this side for that.

## What Changes

- The default `POSTER_SOURCE_URL` becomes `https://tvtime.dev`. The variable
  keeps working exactly as before when set.
- `PosteriaApiPosterSource` is renamed `MarqueeApiPosterSource`, so the class is
  named after the API rather than a domain that may change again.
- The README, `docs/testing.md` and `openspec/config.yaml` name tvtime.dev as
  the poster search service. Mentions of Posteria as Marquee's predecessor stay.
- The poster search request, the response handling and the API version (`v2`)
  are unchanged.

## Capabilities

### Modified Capabilities

- `poster-sources`: the documentation names tvtime.dev as the hosted poster
  search service.

## Impact

- Code: `src/bootstrap.php`, `src/Poster/Source/MarqueeApiPosterSource.php`
  (renamed), its unit test (renamed).
- Docs: `README.md`, `docs/testing.md`, `openspec/config.yaml`.
- Users: none visible. Installs on this release search tvtime.dev directly;
  older installs reach it through the posteria.app redirect until that domain
  lapses.
