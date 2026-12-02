# Tasks

## 1. Point Find Posters at tvtime.dev

- [x] 1.1 Change the `POSTER_SOURCE_URL` default in `src/bootstrap.php` to `https://tvtime.dev`. Verify `grep -rn "posteria.app" src` returns nothing.
- [x] 1.2 Rename `PosteriaApiPosterSource` to `MarqueeApiPosterSource` (class, file, bootstrap wiring) and its test to `MarqueeApiPosterSourceTest`. Verify `grep -rn PosteriaApiPosterSource src tests` returns nothing.
- [x] 1.3 Update the test's expected base URL to tvtime.dev, and make the no-time-sync test check the request path for `/time`, since "tvtime" contains "time". Verify `composer test -- --filter MarqueeApiPosterSourceTest` passes.

## 2. Documentation

- [x] 2.1 Name tvtime.dev as the poster search service in `README.md` (intro, Find Posters feature, FAQ, Acknowledgements), keeping the mentions of Posteria the project. Verify `grep -n posteria.app README.md` returns nothing.
- [x] 2.2 Update `docs/testing.md` and `openspec/config.yaml` the same way. Check `CLAUDE.md` and the rest of `docs/` for anything stale. Verify `grep -rn "posteria.app" docs CLAUDE.md openspec/config.yaml` returns nothing.

## 3. Gates

- [x] 3.1 Run `composer test`, `composer stan` and `composer cs` and verify all three pass.
