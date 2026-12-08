# Tasks

## 1. Spacing

- [x] 1.1 Give the poster lock fieldset in `templates/plex.html.twig` a modifier class, and in `public/assets/app.css` give it a top margin so the gap above it matches the other sections: 22px on desktop (`.form` gap 6px + 16px) and 24px in the tray (`.sheet__body .check` margin 8px + gap 6px + 10px). Verified by an asset test asserting the class is on the lock fieldset and both rules exist
- [x] 1.2 `composer test`, `composer stan` and `composer cs` pass

## 2. Check on :dev

- [x] 2.1 On the `:dev` image, look at the import page on desktop and in the phone tray, and confirm the re-download option no longer reads as part of the lock section Confirmed by Jereme 2026-12-08 on desktop and the phone tray

## Workflow follow-up

- Archive in the open 2.17.0 PR (#127) after `:dev` is checked, so code and specs merge together.
