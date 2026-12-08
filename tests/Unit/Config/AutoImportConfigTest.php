<?php

declare(strict_types=1);

namespace App\Tests\Unit\Config;

use App\Config\AutoImportConfig;
use App\Plex\Import\ImportLock;
use App\Plex\PlexMediaType;
use PHPUnit\Framework\TestCase;

final class AutoImportConfigTest extends TestCase
{
    public function testMediaTypesReflectToggles(): void
    {
        $config = new AutoImportConfig(
            enabled: true,
            importMovies: true,
            importShows: false,
            importSeasons: true,
            importCollections: false,
        );

        self::assertSame([PlexMediaType::Movie, PlexMediaType::Season], $config->mediaTypes());
    }

    public function testLockSettingOffMeansTheRunWritesNothing(): void
    {
        $config = new AutoImportConfig(true, true, false, false, false);

        self::assertFalse($config->lockImported);
        self::assertSame(ImportLock::None, $config->importLock());
    }

    /**
     * Never LockAll: a scheduled run locks only what it downloaded, so a quiet
     * run sends Plex nothing and a poster unlocked in Plex stays unlocked.
     */
    public function testLockSettingOnLocksOnlyDownloadedPosters(): void
    {
        $config = new AutoImportConfig(true, true, false, false, false, lockImported: true);

        self::assertSame(ImportLock::LockDownloaded, $config->importLock());
    }
}
