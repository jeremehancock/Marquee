# Tasks

## 1. Check Plex's behavior first

- [x] 1.1 On the live Plex server, pick one test item: read its `thumb` path, lock it with `PUT /library/metadata/<key>?thumb.locked=1`, read `thumb` again, then unlock it with `thumb.locked=0` and read once more. Record in design.md (Risks) whether the thumb path changed. Done means the answer is written down and, if the path changes, design.md says the import records the path read after the lock
- [x] 1.2 Check whether a poster Kometa uploaded shows `locked="1"` on its thumb field, or record why it cannot be checked. Not checkable here (no Kometa); recorded under Open Questions in design.md, and the README makes no claim that depends on it

## 2. Plex write path (plex-export)

- [x] 2.1 Add `unlockPoster()` to `PlexPosterWriter` and `HttpPlexClient` (`PUT ...?thumb.locked=0`), verified by a `HttpPlexClientTest` case asserting the method, path and query for both lock and unlock
- [x] 2.2 Update any test doubles that implement `PlexPosterWriter` so `composer stan` passes

## 3. Import applies the lock choice (plex-import)

- [x] 3.1 Add the `ImportLock` enum (`None`, `LockAll`, `UnlockAll`, `LockDownloaded`) and an `ImportLock $lock = ImportLock::None` parameter on `ImportService::import()`, threaded through to `importItem()`
- [x] 3.2 Inject `PlexPosterWriter` into `ImportService`; after a skipped item's `reconcileFacts` and after an imported item's `upsert`, lock or unlock according to the enum; never in a failure branch. If task 1.1 found the thumb path changes on lock, record the post-lock path
- [x] 3.3 Wrap each lock call so a refusal is logged as a warning, counted, and never turns the item into a failure or stops the loop
- [x] 3.4 Add `locked`, `unlocked` and `lockFailed` counts to `ImportResult`, and have `summary()` mention them only when non-zero
- [x] 3.5 `ImportServiceTest`: Leave as is writes nothing; LockAll locks downloaded and skipped items; UnlockAll unlocks both; LockDownloaded locks downloaded only; failed items are never locked; a refused lock leaves the item counted as imported/skipped and the next item still locked; excluded libraries are untouched; summary wording for each case. Verified by `composer test`
- [x] 3.6 `PlexImportController`: read the `lock` field (`lock` to LockAll, `unlock` to UnlockAll, anything else or missing to None) and pass it to the import. `PlexImportTest` covers all three values plus a missing and a bogus value
- [x] 3.7 `templates/plex.html.twig`: add the "Plex poster lock" radio group (Leave as is checked, Lock, Unlock) with a one-line hint, shown with `x-show="ready"` like the re-download box, with a template comment saying why the condition must stay identical. A functional test asserts the three radios, the default, and that the group's `x-show` condition equals the Import button's. Check the mobile import tray still renders it (`ImportTrayReuseTest`)
- [x] 3.8 Update `docs/testing.md` with a live check: import a small library with Lock chosen, confirm in Plex that its items show `locked="1"`, then import with Unlock and confirm they are unlocked

## 4. The auto-import setting (auto-import, settings)

- [x] 4.1 Add `SettingKey::AutoImportLock` (`auto_import_lock`, seeded from `AUTO_IMPORT_LOCK`, default `false`) and `AutoImportConfig::$lockImported`, verified by `AutoImportConfigTest` and `SettingsSeederTest` cases
- [x] 4.2 `AutoImportService` passes `ImportLock::LockDownloaded` when the setting is on and `ImportLock::None` when off, verified by two `AutoImportServiceTest` cases
- [x] 4.3 `SettingsForm` and `templates/settings.html.twig`: a "Lock imported posters in Plex" checkbox under "What to import" in the Auto-import section, with a hint saying it locks only posters a scheduled run downloads, does not lock posters imported earlier, and that turning it off unlocks nothing. Verified by `SettingsFormTest` (load and save) and `SettingsScreenTest` (the checkbox and hint render)
- [x] 4.4 Add `AUTO_IMPORT_LOCK` to the Auto-import table in `docs/configuration.md`, verified by `ConfigurationSurfaceTest` passing

## 5. README

- [x] 5.1 Add a "Locking posters in Plex" section with: what locking does; the side-by-side table (where, what it locks, when, can it unlock); why the two differ; the "getting started" note that the setting does not lock existing posters and one manual import with Lock covers them; the day-by-day example; and the undo. Start from the draft agreed in the exploration on ticket Marquee #6. No em dashes in new text
- [x] 5.2 Point to that section from the Features list and from Usage step 1 (Import from Plex)
- [x] 5.3 Reword the FAQ paragraph that says "a poster Marquee only imported was never locked" so it is true when a lock option was used, and link to the new section
- [x] 5.4 Read the README end to end and confirm every statement about locking matches the specs in this change (the settings spec requires documented claims to match the code)

## 6. Integration

- [x] 6.1 `composer test`, `composer stan` and `composer cs` all pass
- [x] 6.2 On the `:dev` image against the live server: a manual import with Lock locks skipped items, a manual import with Unlock reverses it, and with the auto setting on, a scheduled run locks a newly added item and leaves an unchanged unlocked item alone. Record the results as a comment on ticket Marquee #6 Done 2026-12-08: manual Lock and Unlock on Collections, the auto-import setting (log: 'Imported 1 poster. Skipped 206 unchanged. Locked 1 in Plex.'), and the phone tray resetting to Leave as is

## Workflow follow-up

- Ship with `/shipit` once tasks are complete.
- Archive only after the `:dev` image has been validated, in the same PR as the code.
- Reply on GitHub issue #120 once released.
