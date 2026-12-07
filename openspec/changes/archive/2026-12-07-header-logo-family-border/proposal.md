# Proposal

## Why

The header logo's square is painted the same colour as the page (`#1c1e24`), so its
edge disappears and the mark reads as three loose posters rather than an app icon.
The sibling projects (the CLIX site, getmarquee.now) give every logo a thin light
ring and a soft shadow for exactly this reason; Marquee's own header is the one place
the family's mark still sits flat on the page.

## What Changes

- The header brand mark gains the family border: the CLIX site's 1px light ring
  (`0 0 0 1px rgba(255,255,255,.14)`) and a soft drop shadow, taken from Marquee's
  own depth scale (`--elev-2`, the same 6px-down, 16px-soft shape).
- The ring's corners follow the logo's own rounded square (rx 12 on a 64-unit
  square, 18.75%), not the CLIX site's 22%, so the ring hugs the drawn edge instead
  of cutting inside or floating off it.
- No change to the mark's shapes, size, colours, `logo.svg`, the favicon, or the
  manifest icons. No new setting.

## Capabilities

### New Capabilities

(none)

### Modified Capabilities

- `application-shell`: adds a requirement that the header brand mark is set off
  from the page by a ring that follows its rounded square. The existing "Header brand
  mark matches the logo asset" requirement is unchanged.

## Impact

- `public/assets/app.css`: the `.brand__logo` rule gains `border-radius` and
  `box-shadow`.
- `tests/`: a test pinning the ring and that its radius matches the SVG's own corner.
- Docs: nothing user-facing describes the header logo's styling; no doc changes
  expected.
- Follow-on: ticket "getmarquee.now: family border on every logo, and new
  screenshots" depends on this shipping (new screenshots of the header).
