# Tasks

## 1. Emphasise Close

- [x] 1.1 In `templates/gallery.html.twig`, give the `matchingLeave` button `btn--accent` when `matching.done && !matchingCount('failed')`, the exact condition under which the apply button beside it is hidden after a run. Leave its label, action and `aria-disabled` alone. Verify with 1.2.
- [x] 1.2 Add a test to `tests/Unit/Asset/DialogFocusTest.php`, or the closest existing test of the review's markup, that pins the condition on that button and that it still starts from the plain `btn` class. Verify that it fails without 1.1 and passes with it.
- [x] 1.3 In `docs/testing.md`, extend the "The button beside **Change posters**" row: Close is amber once the run finishes with nothing failed, and secondary while Retry failed is offered. `README.md` does not describe the button's appearance and needs no edit. Verify against the spec.

## 2. Check the whole thing

- [x] 2.1 Run `composer test`, `composer stan` and `composer cs`. All must pass.
- [ ] 2.2 Owner applies a matching set on `:dev`, on a desktop and on a phone. Cancel and Stop are secondary, and Close turns amber when the run finishes with no failures.
