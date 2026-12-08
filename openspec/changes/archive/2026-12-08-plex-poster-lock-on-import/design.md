# Design

## Context

Today the only code that locks a poster is `PlexExportService`, which calls
`PlexPosterWriter::lockPoster()` (a `PUT /library/metadata/<key>?thumb.locked=1`)
after Send to Plex or Change poster. Import is read-only toward Plex:
`ImportService` depends on `PlexClient` only, and decides per item whether to
download the poster or skip it as unchanged (by comparing Plex's thumb path,
which carries a version token, with the one recorded at the last import).

Auto-import (`AutoImportService`) calls the same `ImportService::import()` with
every non-excluded library and the configured media types. Settings live in
`SettingKey`, are resolved into `AutoImportConfig` at bootstrap, and are edited
through `SettingsForm` and `templates/settings.html.twig`.

The import runs inside the HTTP request that started it (the screen shows a
"keep this page open" overlay), bounded by `max_execution_time = 600` and
nginx's `fastcgi_read_timeout 600`.

## Goals / Non-Goals

**Goals:**
- One import code path for both ways of locking. They differ only in which items
  a lock applies to, so that difference is a parameter, not a second loop over
  the library.
- A lock is applied right after the item it belongs to, so an import cut short
  leaves Plex's locks matching what was imported.

**Non-Goals:**
- A lock action anywhere other than the import screen and the auto-import
  setting (for example, a per-poster "Lock" in the gallery). Send to Plex already
  locks a single poster.
- Showing in Marquee whether an item is currently locked in Plex.
- Changing the Kometa overlay label. That stays tied to uploads (Send to Plex).

## Decisions

### One value says what an import does to locks

`ImportService::import()` takes a new parameter, an enum along the lines of
`ImportLock`, with four cases:

| Case | Used by | Applies to |
|---|---|---|
| `None` | default; manual "Leave as is"; auto with the setting off | nothing |
| `LockAll` | manual "Lock" | every item imported or skipped |
| `UnlockAll` | manual "Unlock" | every item imported or skipped |
| `LockDownloaded` | auto with the setting on | only items whose poster was downloaded |

*Alternative:* a `bool $lock` plus a `bool $includeSkipped`. Rejected: it allows
"unlock only downloaded", which nothing asks for, and makes the two rules from
the proposal something every caller has to assemble correctly. With an enum the
manual and scheduled policies each have one name.

The default is `None`, so every existing caller keeps today's behavior without
being touched.

### Lock where the item is decided, after it succeeds

`importItem()` already ends each item in one of three places: skipped (after
`reconcileFacts`), imported (after `upsert`), or failed. The lock call goes after
the first two, guarded by the enum, and never in the failure branches. That gives
"every item whose import succeeded" for the `*All` cases and "only downloaded"
for `LockDownloaded` without a second pass.

*Alternative:* collect rating keys during the import and lock them all at the
end. Rejected: an import that hits the 600-second limit would have imported items
it never locked, and the user would have no way to tell which.

### `ImportService` gets the writer it needs

`ImportService` takes `PlexPosterWriter` as a new constructor dependency (the
container already maps it to `HttpPlexClient`). `PlexPosterWriter` gains
`unlockPoster()`, a `PUT ...?thumb.locked=0` next to `lockPoster()`.

The writer is an optional, last parameter, like the logger before it, so the
many direct constructions in tests keep working. Building this found that the
container's autowiring **skips optional constructor parameters**, so in
production the import had been running with no logger at all (its warnings were
never written), and would have had no writer either. `bootstrap.php` now names
both explicitly for `ImportService`, a functional test pins each, and
`import()` throws a `LogicException` if asked to lock without a writer, rather
than quietly locking nothing.

### A refused lock is counted, logged, and passed over

Each lock call is wrapped on its own. A failure is logged as a warning with the
item's title and rating key, counted in `ImportResult`, and the item stays
counted as imported or skipped. `ImportResult` gains `locked`, `unlocked`,
`lockFailed` and `unlockFailed` counts (an import only ever does one of the two,
so the summary names the one that happened), and `summary()` adds a sentence only when one of them is
non-zero, for example: "Imported 12 posters. Skipped 2,988 unchanged. Locked
3,000 in Plex." and "3 could not be locked."

### The form sends one field with three values

The screen renders three radio buttons named `lock` (`leave`, `lock`, `unlock`),
`leave` checked. The controller maps `lock` to `LockAll`, `unlock` to
`UnlockAll`, and anything else, including a missing field, to `None`, so a
malformed post can never lock anything.

Radios are used rather than a checkbox plus a separate unlock control, because a
single field cannot ask for both.

The group is shown with `x-show="ready"`, the same condition as the Import button
and the re-download box. The reasoning in that box's template comment applies
unchanged: the radios are not owned by the form's Alpine state, so a hidden
selection still submits, and tying visibility to the submit condition is what
stops a choice applying out of sight.

The phone's import tray keeps the form loaded between imports and rewinds it
by hand (`_rewindImportForm` in `gallery.js`), clearing `force` because no
x-model reaches it. The lock radios are unbound for the same reason, so the
rewind also puts them back to `leave`; otherwise a second import in the same
tray would lock or unlock without being asked.

### The setting is one more auto-import key

`SettingKey::AutoImportLock` (`auto_import_lock`, seeded from `AUTO_IMPORT_LOCK`,
default `false`), resolved into `AutoImportConfig::$lockImported`, edited by a
checkbox in the Auto-import section of the settings screen.
`AutoImportService` passes `AutoImportConfig::importLock()`, which is
`LockDownloaded` when the setting is on and `None` otherwise.

Nothing tested that every seeded variable appears in `docs/configuration.md`, so
`ConfigurationSurfaceTest` now checks each `SettingKey` variable is listed there.

### The README carries the explanation, and the screens echo it

The comparison table, the "getting started" note and the undo live in a new
README section, "Locking posters in Plex". The help text on the import screen and
the settings screen uses the same words and does not try to repeat the table.

## Risks / Trade-offs

- **[Locking might change the thumb's version token]** → Checked on the live
  server (2026-12-08, task 1.1): neither locking nor unlocking changes the thumb
  path (`/library/metadata/<key>/thumb/<version>` stayed identical across lock,
  unlock and re-lock), and the lock flag reads back correctly each time. An
  import therefore keeps seeing a locked poster as unchanged, so no re-download
  loop is possible and the import records the thumb path exactly as it does today.
- **[A manual Lock on a very large library can hit the 600-second limit]** →
  Locking adds one small request per item, around tens of milliseconds each on a
  local network. Because locks are applied item by item (above), a cut-short run
  leaves consistent results and can simply be run again. If live timing shows
  real libraries getting close, Plex's batch edit
  (`PUT /library/sections/<id>/all?type=<n>&id=<a>,<b>,...&thumb.locked=1`, the
  same endpoint the overlay label uses) is the fallback. It is not used from the
  start because per-item locking is proven, and batching would bring back the
  "imported but not locked" gap.
- **[A new item can be locked with a poor first poster]** → With the auto setting
  on, an item imported before Plex settles on its artwork is locked as it is. This
  is accepted: it is what "keep what Plex shows" means, and the README says how to
  unlock.
- **[The user unlocks in Plex and expects Marquee to keep it unlocked]** → The
  auto setting skips unchanged posters by design, so it never re-locks one. Only a
  manual Lock does, and the user asked for that one.

## Migration Plan

No data migration. The setting defaults to off and the import choice to Leave as
is, so an upgraded install behaves exactly as before. Rollback is turning the
setting off; posters already locked stay locked, and a manual import with Unlock
chosen reverses them.

## Open Questions

- Do posters uploaded by Kometa arrive in Plex already locked? **Not checked**
  (2026-12-08): the maintainer does not run Kometa, so there is no item to read.
  Nothing depends on the answer. The README makes no claim either way, and
  locking an already-locked poster is harmless, so a Kometa user who runs a
  manual import with Lock gets the same result whichever it is.
