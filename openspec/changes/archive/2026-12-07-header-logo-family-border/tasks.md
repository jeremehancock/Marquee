# Tasks

## 1. Header mark border

- [x] 1.1 Add `border-radius: 18.75%` and `box-shadow: 0 0 0 1px rgba(255, 255, 255, .14), var(--elev-2)` to `.brand__logo` in `public/assets/app.css`, and add `18.75%` with its reason to `DesignTokenContractTest`'s off-scale radii, with a short comment on why the radius comes from the SVG's rx/width rather than the family's 22%; verify by loading the app and seeing a ring that hugs the square's corners and an unclipped shadow
- [x] 1.2 Add a test in `tests/Functional/ApplicationShellTest.php` that reads the first rect's `rx`/`width` from `public/assets/logo.svg`, computes the expected percentage, and asserts the `.brand__logo` rule's `border-radius` equals it and its `box-shadow` carries a `0 0 0 1px` ring; verify it passes, and fails when the rx in `logo.svg` is changed temporarily
- [x] 1.3 Run `composer test`, `composer stan` and `composer cs` and verify all three pass
- [x] 1.4 Check `README.md`, `docs/` and `CLAUDE.md` for anything this makes stale and verify none describes the header logo's styling (or fix it)

## Workflow follow-up

- Ship with `/shipit`; validate the `:dev` image before archiving.
- After release, unblock the getmarquee.now ticket (new screenshots of the header).
