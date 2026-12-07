# Design

## Context

The header mark is an inline `<svg class="brand__logo">` in `templates/layout.html.twig`,
36px square, whose first shape is `<rect width="64" height="64" rx="12" fill="#1c1e24"/>`
(the same as `public/assets/logo.svg`, which `ApplicationShellTest` already keeps in
step). `#1c1e24` is `--bg`, so the square has no visible edge. The CLIX site solves the
same problem with `border-radius: 22%` plus a two-part `box-shadow`.

## Goals / Non-Goals

**Goals:**
- Same look as the family's logos, with corners that match Marquee's square.
- A test that fails if the logo's corner changes and the ring doesn't.

**Non-Goals:**
- Changing `logo.svg`, the favicon, or manifest icons (they have their own
  surroundings: the browser tab and the home screen).
- Restyling the brand text or the header bar.

## Decisions

- **CSS `box-shadow` on the `<svg>`, not a stroke inside the SVG.** A stroke would
  change the mark's geometry and break the "header matches the asset" requirement,
  and would need to be added to the favicon too. A box-shadow is outside the mark and
  is how the family already does it. The spread-only first shadow (`0 0 0 1px`) is the
  ring; the second is the soft lift.
- **`border-radius: 18.75%`, derived from rx 12 / 64, not CLIX's 22%.** `box-shadow`
  follows the element's `border-radius`, so the radius has to equal the drawn corner
  for the ring to hug it. A percentage (rather than 6.75px) keeps it right if the mark
  is ever resized.
- **The test derives the expected radius from `logo.svg`.** It reads the first rect's
  `rx` and `width` from the asset, computes the percentage, and compares it with the
  `.brand__logo` rule in `app.css`, plus checks the rule carries the 1px ring. That is
  what makes a corner change without the ring fail, rather than a hard-coded `18.75%`
  that would pass while the two drifted. It lives with the existing brand-mark test in
  `tests/Functional/ApplicationShellTest.php`.
- **The ring is CLIX's; the lift is Marquee's own `--elev-2`.** The design-token
  contract (`DesignTokenContractTest`) only lets depth come from the `--elev-*` scale.
  `--elev-2` already carries a `0 6px 16px` shadow, the same shape as CLIX's (at .28
  rather than .35, plus a faint tight edge), so it gives the family look without a new
  loophole in the contract. Copying CLIX's shadow verbatim was considered and turned
  down by the user for that reason. The ring is spread-only at zero offset, the same
  kind as the status lights' rings.
- **18.75% joins the radius contract's short list of off-scale values**, with its
  reason: it traces a corner drawn in `logo.svg`, not a surface on the corner scale.

## Risks / Trade-offs

- [The 6px-down shadow could be clipped by the header] → The header has 14px vertical
  padding and no `overflow: hidden`, so the shadow has room; checked by eye in the
  running app.
- [The shadow could look heavy on the translucent header over a light poster] → The
  header only shows content passing under it while scrolling away; the ring at `.14`
  is subtle. Checked by eye.
