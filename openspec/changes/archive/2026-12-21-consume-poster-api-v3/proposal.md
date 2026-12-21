# Proposal

## Why

Mediux is a community library of artist-made posters, and until now Find Posters could not reach it. The poster search service now offers it for movies, shows, seasons and collections, so Marquee users can pick from artwork none of the current four services carry.

Mediux asks for one thing in return: the creator's name has to be shown with their artwork. Marquee has no way to do that today, so switching over means adding it.

## What Changes

- Find Posters searches **v3** of the poster search service instead of v2. The request is otherwise the same, and v2 stays available.
- **Mediux** appears as its own section in Find Posters and as a fifth logo in the "Posters provided by" credit. It comes last in both, so no existing section moves.
- A poster that names its **creator** shows that name in the full-screen preview, which every poster passes through before it can be used. This depends on the poster carrying a name, never on which service sent it.
- Marquee asks for **up to 500 posters** instead of accepting the service's default of 200. Today the cut-off silently removes whole services from popular titles. On v3 with the default, *Dune* (2021) shows no TVDB or fanart.tv posters at all, although they exist. Adding Mediux without this would push out more.
- When a browser cannot show a result's small image, Marquee tries the full-size one. Mediux's small images use AVIF, a newer format that older browsers cannot open.

Not breaking. No new setting, no new credential, and nothing stored to migrate.

## Capabilities

### New Capabilities

None. This extends existing behavior.

### Modified Capabilities

- `poster-sources`: Find Posters groups results into five named sections, ending with Mediux. New requirements cover showing a creator's name, asking for the service's full result, and falling back when a small image cannot be shown.
- `application-shell`: the provider credit names five services, adding Mediux last. The scenario that required Mediux to be absent is replaced.

## Impact

- **Code**: `MarqueeApiPosterSource`, `PosterCandidate`, `PosterProvider`, `ChangePosterController`, `templates/gallery.html.twig`, `templates/partials/_attribution.html.twig`, `public/assets/gallery.js`, `public/assets/app.css`.
- **Asset**: a Mediux logo in `public/assets/providers/`. The owner supplied it, and this change adds a prepared copy.
- **Tests**: several existing tests use `mediux` as their example of an unknown service, or assert that Mediux is not mentioned. They need new examples rather than deletion.
- **Docs**: `README.md`, `docs/testing.md`, `CLAUDE.md` and `openspec/config.yaml`.
- **External**: v3 is already live on tvtime.dev. Mediux confirmed on 2026-12-21 that a hosted service may use its API.
- **Not included**: the Marquee website, which is a separate repository and lists the services in two places.
