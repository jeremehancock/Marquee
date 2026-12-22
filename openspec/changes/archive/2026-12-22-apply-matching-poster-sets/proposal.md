# Proposal

## Why

Mediux creators usually make posters in matching sets: a show with every season, or a film collection with every film in it. Marquee can show these posters, but only applies them one at a time. Giving a six-season show a matching look means opening seven posters, finding the same creator each time, and confirming each one.

## What Changes

- When a Find Posters result belongs to a set, its full-screen preview offers **View matching set** beside **Use this poster**.
- That opens a review of the set: each item in the user's library that the set has a poster for, with its current poster beside the new one, and the creator's name.
- Items are ticked to begin with and can be unticked. A Plex collection whose name does not match the set's is left unticked, because it may be the user's own mix of films.
- **Change posters** applies the ticked ones, one after another. Each shows whether it worked, a failure does not stop the rest, and failures can be retried.
- Every poster goes through the same checks, upload and Plex lock as a poster changed on its own.
- **Bug fix:** when a poster search corrects an item's outdated TMDB id, Marquee currently erases the record of which show or collection that item belongs to. This feature relies on that record, as Related Posters already does.
- **Bug fix:** on a phone, changing one poster and then swiping to the next category could show the old poster, because the copy held for the swipe was not discarded.

Not breaking. No new setting, nothing new stored, and changing one poster works as it does today.

## Capabilities

### New Capabilities

None. This extends existing behavior.

### Modified Capabilities

- `poster-sources`: adds viewing and applying a matching set. A candidate can now also be applied from the set review, which must name the creator as the preview does. Correcting a TMDB id must leave the item's other facts alone.

## Impact

- **Needs first:** `GET /marquee/api/v3/sets` on tvtime.dev, planned there as `add-mediux-sets-endpoint`. Until it is deployed, results carry no set and the new button never appears.
- **Code:** the poster source client, a new service that matches a set to the library, `ChangePosterController`, a new `matching-set` address and a JSON reply from the existing change address, `gallery.html.twig`, `gallery.js` and `app.css`.
- **Docs:** `README.md`, `docs/testing.md`, `openspec/config.yaml`, and the creator rule in `CLAUDE.md`, which says the preview is the only way to apply a candidate.
