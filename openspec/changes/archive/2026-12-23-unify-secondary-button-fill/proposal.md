# Proposal

## Why

The same secondary button looks different depending on where it is. In a dialog it
is a grey outline, over a full-screen poster a black one, and in a phone tray a
solid lighter grey. Changing a poster passes through these within a couple of taps,
so the mismatch is easy to notice and makes one app look like several.

## What Changes

- Secondary buttons get one solid fill, the lighter grey the phone trays already
  use, in dialogs, over posters, in trays and on the page itself.
- Hovering a secondary button lightens it one more step. The current hover color
  becomes the resting color, so it needs a new one.
- Delete and other destructive buttons get a muted red fill and a lighter red label,
  so a solid Cancel beside one does not draw more attention than it does.
- A switched-off button becomes hollow: darker than its surroundings, with an outline
  and a muted label. It is drawn today in the same grey that working buttons are
  about to take, so without this "off" and "on" would look alike.
- Page numbers in the pagination take the same fill, since they sit in one row with
  buttons that are changing.

Unchanged: amber primary buttons, the header's navigation, the phone sort icon, and
every button's size, wording and behavior.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `visual-design`: adds requirements that a secondary button looks the same on every
  surface, that a destructive button is not outweighed by the button beside it, and
  that a switched-off button cannot be mistaken for a working secondary one.

## Impact

- `public/assets/app.css`: the shared button rules, two new color tokens, and the
  removal of the per-place overrides they replace.
- Stylesheet tests in `tests/Unit/Asset/`.
- `docs/testing.md`: a visual check of the buttons.
- No template, script, server, setting or dependency changes.
