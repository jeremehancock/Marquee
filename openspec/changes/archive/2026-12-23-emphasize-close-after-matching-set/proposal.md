# Proposal

## Why

When a matching set has been applied and nothing failed, the review is left with
one button, Close, drawn as a secondary button. It is the only thing left to do,
but it looks like the lesser of two choices, as if a step were missing.

## What Changes

- Once a run has finished with no failed posters, Close is drawn with the primary
  (amber) emphasis. This includes a run the user stopped early and one where some
  posters were stored but not sent to Plex: neither leaves anything to retry here.
- While anything can still be applied, stopped or retried, the button keeps its
  secondary style. After a run with failures, Retry failed stays the primary one.
- Close also stays secondary when nothing was applied: a set that could not be
  loaded or has nothing to change, and a single poster opened full screen from
  the review.

The button's wording, position and behavior do not change.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `poster-sources`: adds a requirement for which button in the matching set review
  carries the emphasis once a run has finished.

## Impact

- `templates/gallery.html.twig`: the review's second footer button.
- A test beside the existing ones for the review's markup.
- `docs/testing.md`: the manual check that describes this button.
- No server code, stylesheet, setting or dependency changes.
