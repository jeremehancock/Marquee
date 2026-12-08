# Proposal

## Why

Marquee locks a poster in Plex only when it uploads one, so a poster that was
only imported stays unlocked and a Plex metadata refresh can quietly replace it.
People who arrive with posters already set by other tools (for example Kometa)
want what Plex shows today to stay put, and once Marquee is set up most of them
never run a manual import again, so protecting new arrivals has to happen on the
schedule too (GitHub issue #120).

## What Changes

- The Import from Plex screen gains a **Plex poster lock** choice: *Leave as is*
  (the default, today's behavior), *Lock*, or *Unlock*. Lock and Unlock apply to
  **every** item the import covers in the chosen libraries, whether its poster
  was downloaded or skipped as unchanged. This is the "lock all" the issue asks
  for, and Unlock is its undo.
- The choice is offered on exactly the condition that makes the Import action
  available, like the existing re-download option.
- Auto-import gains a setting, **Lock imported posters in Plex**, off by
  default. While it is on, each scheduled run locks **only** the posters it
  downloaded (new or changed). Skipped posters are not touched, so a run where
  nothing changed sends Plex nothing extra and a poster the user unlocked in
  Plex stays unlocked. Turning the setting off unlocks nothing.
- The setting is seeded from a new environment variable, `AUTO_IMPORT_LOCK`,
  like every other auto-import setting.
- Marquee can lock and unlock a linked item's poster in Plex without uploading
  or selecting an image. Locking or unlocking never changes the poster Marquee
  stores, and a lock that fails never fails the item's import.
- The import summary reports how many posters were locked or unlocked, and how
  many could not be.
- The README gains a section that explains the two ways of locking side by side,
  and why they differ on purpose. The Features list, Usage, the FAQ paragraph
  that says imported posters are never locked, and `docs/configuration.md` are
  brought in line.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `plex-export`: locking and unlocking an item's poster becomes something the
  system does on its own, without an upload; and the documentation is required to
  explain the manual and scheduled ways of locking and how they differ.
- `plex-import`: the import screen offers the poster lock choice, an import
  applies it to every item it covers, and the summary reports it.
- `auto-import`: a scheduled run locks the posters it downloaded when the lock
  setting is on.
- `settings`: the auto-import section of the settings screen offers the lock
  setting, and says it does not lock posters already imported.

## Impact

- **Code:** `PlexPosterWriter` / `HttpPlexClient` (an unlock call next to the
  existing lock), `ImportService` and `ImportResult` (apply the lock choice,
  count it), `PlexImportController` and `templates/plex.html.twig` (the choice),
  `AutoImportService` and `AutoImportConfig` (pass the setting through),
  `SettingKey`, `SettingsForm` and `templates/settings.html.twig` (the setting).
- **Plex:** new write requests during an import when a lock option is in use:
  one per covered item on a manual Lock or Unlock, one per downloaded poster on a
  scheduled run. Import stays read-only toward Plex when the choice is *Leave as
  is* and the setting is off.
- **Docs:** `README.md`, `docs/configuration.md`.
- **No migration.** No database change; the new setting defaults to off, so an
  existing install behaves exactly as before until someone opts in.
