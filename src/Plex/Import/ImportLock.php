<?php

declare(strict_types=1);

namespace App\Plex\Import;

/**
 * What an import does to each item's poster lock in Plex.
 *
 * The manual import and the scheduled one lock different sets of items on
 * purpose, and each of those policies has exactly one name here so that no
 * caller has to assemble it from flags:
 *
 * - A manual Lock or Unlock is the user asking, right now, for the libraries
 *   they picked, so it covers every item whose import succeeded: downloaded or
 *   skipped as unchanged. This is the "lock all" of GitHub issue #120.
 * - The scheduled run covers only the posters it downloaded. It runs on a
 *   timer, so a quiet run must send Plex nothing, and a poster the user unlocked
 *   in Plex must stay unlocked until it actually changes.
 *
 * There is deliberately no "unlock only downloaded": nothing asks for it.
 */
enum ImportLock
{
    /** Write nothing to Plex. Every import's behavior before locking existed. */
    case None;

    /** Lock every item whose import succeeded (manual "Lock"). */
    case LockAll;

    /** Unlock every item whose import succeeded (manual "Unlock"). */
    case UnlockAll;

    /** Lock only items whose poster was downloaded (scheduled, setting on). */
    case LockDownloaded;

    /**
     * Read the import screen's `lock` field. Anything unrecognised, including a
     * missing field, is None, so a malformed post can never lock anything.
     */
    public static function fromFormValue(mixed $value): self
    {
        return match ($value) {
            'lock' => self::LockAll,
            'unlock' => self::UnlockAll,
            default => self::None,
        };
    }

    public function appliesToSkipped(): bool
    {
        return $this === self::LockAll || $this === self::UnlockAll;
    }

    public function appliesToDownloaded(): bool
    {
        return $this !== self::None;
    }

    public function unlocks(): bool
    {
        return $this === self::UnlockAll;
    }
}
