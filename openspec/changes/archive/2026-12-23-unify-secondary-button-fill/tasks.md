# Tasks

## 1. The shared button

- [x] 1.1 In `public/assets/app.css`, add `--surface-3` and `--border-strong`, and give `.btn`, its hover, `.btn--danger` and its hover the values in design Decision 1. Give `.pagination__page` the same resting and hover fill. Verify with 1.5.
- [x] 1.2 Draw the off state hollow (Decision 2) and correct the comment above it, which explains the old fill. Verify that `DisabledStateTest` passes and with 1.5.
- [x] 1.3 Remove the fill, border and press-colour overrides named in Decision 3, keeping their sizes and layout. Verify by searching the file for remaining `.btn` background rules.
- [x] 1.4 Keep the shared hover off the header's entries (Decision 4). Verify in 2.2 that hovering a header entry looks the same before and after.
- [x] 1.5 Extend the stylesheet tests: the off fill differs from the working secondary fill; no context sets its own secondary or danger fill, except the header and the cards' hover; danger labels reach 4.5:1 at rest and on hover, computed from the declared values. Adjust the minimum rule counts in `DisabledStateTest` if removing the tray's press rule takes them below their floor. Verify that each new test fails on the current stylesheet.
- [x] 1.6 Add a check to `docs/testing.md`: Close over a poster and Cancel in Send to Plex look the same, Delete is red and solid, and a switched-off button is hollow. Verify against the spec. `README.md` does not describe button colours; its screenshots, if any show buttons, are the owner's to retake.

## 2. Check the whole thing

- [x] 2.1 Run `composer test`, `composer stan` and `composer cs`. All must pass.
- [x] 2.2 Compare before and after in a browser, at desktop and phone widths: a confirmation with Delete, the poster preview, the matching set review, a card's actions, a tray, sort, pagination, the header with a pointer over it, and a switched-off button.
- [x] 2.3 Owner checks the same places on `:dev`, on a desktop and on a phone, and is happy with the greys and the red.
