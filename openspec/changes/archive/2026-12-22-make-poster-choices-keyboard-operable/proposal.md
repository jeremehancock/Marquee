# Proposal

## Why

In the change poster dialog, a poster in the Find Posters or Plex Posters grid is
an image that only answers a mouse click. A keyboard user tabbing through Find
Posters lands on each poster's source link and never on the poster, so they can
leave the app from the grid but cannot choose anything in it. In Plex Posters
there is nothing to land on at all.

## What Changes

- Each poster in both grids becomes a button that opens the same preview, so it
  can be reached with Tab and opened with Enter or Space.
- It shows where focus is, and it has a name that tells the posters apart.
- In Find Posters the poster comes before its source link in the tab order.
- Mouse and touch behave as before.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `poster-editing`: the posters offered in the change dialog are operable by
  keyboard.

## Impact

- `templates/gallery.html.twig` (both grids) and `public/assets/app.css`. Asset
  tests.
- Ships in the same release as the fix for focus after a dialog closes.
