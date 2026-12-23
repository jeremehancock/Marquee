# Design

## Context

See proposal.md for why. What shapes the approach, all in `public/assets/app.css`:

- `.btn` is filled with `--surface`, the colour of panels and dialogs, so there it
  reads as an outline. `.viewer__actions`, `.sheet__body`, `.card__actions` and
  `.panel [data-action="recheck"]` each override that fill for their own background.
- `--surface-2` (`#33363d`) is both the hover fill and the switched-off fill. The
  comment on the off rule allows this because an off button has no hover. It does
  have working neighbours, so that stops being true once `--surface-2` is the resting
  fill.
- The tray and card overrides are more specific than the off rule, so they currently
  win over it: an off button in a tray keeps the working fill.

## Goals / Non-Goals

**Goals:** state each look once, on `.btn` and its variants, and delete the overrides.

**Non-Goals:** the amber button, the header navigation, and `.icon-btn` (the phone
sort icon, which matches the search field beside it).

## Decisions

### 1. Change `.btn` itself, not the three places

| State | Fill | Border | Label |
| --- | --- | --- | --- |
| Rest | `--surface-2` `#33363d` | `--border-strong` `#4b515b` | `--ink`, 9.7:1 |
| Hover | `--surface-3` `#3c4048` | one step lighter than rest | `--ink`, 8.3:1 |
| Danger, rest | 16% `#e4785f` in `--surface-2` | danger at 0.7 | `#f3b0a1`, 5.3:1 |
| Danger, hover | 26% `#e4785f` in `--surface-2` | danger at 0.9 | `#f3b0a1`, 4.6:1 |
| Off | `--bg` `#1c1e24` | `--border-strong` | `--muted`, about 6.3:1 |

`--surface-3` and `--border-strong` are new tokens, but their values are already in
the file as literals. The danger hover is what a card's Delete already uses. The
current danger label, `#e4785f`, is only 3.3:1 on the red fill, which is why the
label changes too.

Alternative: override the fill in dialogs and over posters only. That is a fourth and
fifth exception where the problem is that there are three.

### 2. Off is hollow

Solid means working, hollow means off. `--bg` differs from panels, dialogs and trays;
on the page itself, where no button is switched off today, the border carries it.
Alternative: keep the grey fill and rely on the muted label. Side by side with a
working button that is a difference in text colour only.

### 3. Remove the overrides

The fill rules in `.viewer__actions`, `.sheet__body`, `.card__actions` and the
re-check button go, along with the tray's own press colour: every button already
moves on press. Sizes and layout in those places stay. This is also what lets the
off state show in a tray. Cards keep their amber hover.

### 4. Hold the header still

`.btn:not(…):not(…):hover` is as specific as the header's own hover rule and comes
later, so it already wins there, unnoticed because both say `--surface-2`. With a new
hover colour the header would change too. The shared rule therefore skips anything in
the desktop header, inside `:where()` so that it gains no weight over the variants.
One side effect: the current page's entry no longer lights up under the pointer, which
its own rule always asked for.

## Risks / Trade-offs

- [Buttons on the page, such as sort and pagination, get lighter as well] → Intended:
  one look everywhere. Checked on screen before the change is called done.
- [Colours chosen by calculation can still look wrong] → Compared in a browser at
  desktop and phone widths, and the owner judges them on `:dev`. The danger tint is
  one percentage to adjust.
- [A later rule adds a new override for one place] → A test fails on any secondary
  fill set outside `.btn`, with the header as the named exception.
