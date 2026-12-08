# Proposal

## Why

On the import screen, the "Re-download unchanged posters" option sits closer to
the new Plex poster lock section below it than to anything else, so it reads as
part of that section. The two are unrelated choices, and the grouping misleads.

## What Changes

- The Plex poster lock section on the import screen is separated from the
  option above it by the same space that separates the screen's other sections,
  on desktop and in the phone import tray.
- No behavior changes: the controls, their conditions and what they submit are
  unchanged.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `plex-import`: the import screen's layout keeps the poster lock section visibly
  apart from the re-download option.

## Impact

- `public/assets/app.css` and `templates/plex.html.twig` (one class on the lock
  section). One asset test.
- Ships in the open 2.17.0 release PR alongside the feature it adjusts.
