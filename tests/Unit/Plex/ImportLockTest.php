<?php

declare(strict_types=1);

namespace App\Tests\Unit\Plex;

use App\Database\Database;
use App\Database\PlexItemRepository;
use App\Database\PlexLibraryRepository;
use App\Plex\Import\ImportLock;
use App\Plex\Import\ImportResult;
use App\Plex\Import\ImportService;
use App\Plex\PlexItem;
use App\Plex\PlexLibrary;
use App\Plex\PlexMediaType;
use App\Poster\FilesystemPosterStorage;
use App\Tests\Support\FakePlexClient;
use App\Tests\Support\FakePlexPosterWriter;
use App\Tests\Support\MakesImages;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * What an import does to poster locks in Plex (GitHub issue #120).
 *
 * Most cases import twice against the same storage and database: the first run
 * downloads "Solaris", and the second sees it unchanged and skips it while
 * downloading "Stalker", which is new. That second run is where the manual and
 * scheduled policies differ, so it is the one asserted on.
 */
final class ImportLockTest extends TestCase
{
    use MakesImages;

    private string $dir;
    private FilesystemPosterStorage $storage;
    private PlexItemRepository $items;
    private PlexLibraryRepository $libraries;
    private FakePlexPosterWriter $writer;
    private PlexLibrary $movies;
    private PlexItem $solaris;
    private PlexItem $stalker;

    protected function setUp(): void
    {
        $this->dir = $this->makeTempDir();
        $this->storage = new FilesystemPosterStorage($this->dir, ['jpg', 'jpeg', 'png', 'webp']);
        $database = new Database(':memory:');
        $this->items = new PlexItemRepository($database);
        $this->libraries = new PlexLibraryRepository($database);
        $this->writer = new FakePlexPosterWriter();
        $this->movies = new PlexLibrary('1', 'Movies', 'movie');
        $this->solaris = new PlexItem('10', PlexMediaType::Movie, 'Solaris', 1972, '/t/10', 'Movies');
        $this->stalker = new PlexItem('11', PlexMediaType::Movie, 'Stalker', 1979, '/t/11', 'Movies');
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->dir);
    }

    private function service(FakePlexClient $plex): ImportService
    {
        return new ImportService($plex, $this->storage, $this->items, $this->libraries, null, $this->writer);
    }

    /**
     * Import Solaris alone, then both films with the given lock: Solaris is
     * skipped as unchanged and Stalker downloaded.
     */
    private function secondRun(ImportLock $lock, ?FakePlexClient $second = null): ImportResult
    {
        $this->service(new FakePlexClient([$this->movies], ['1' => [$this->solaris]]))
            ->import(['1'], [PlexMediaType::Movie]);

        $second ??= new FakePlexClient([$this->movies], ['1' => [$this->solaris, $this->stalker]]);
        $result = $this->service($second)->import(['1'], [PlexMediaType::Movie], false, $lock);

        self::assertSame(1, $result->skipped(), 'Solaris should be skipped as unchanged');

        return $result;
    }

    public function testLeaveAsIsWritesNothingToPlex(): void
    {
        $result = $this->secondRun(ImportLock::None);

        self::assertSame([], $this->writer->locked);
        self::assertSame([], $this->writer->unlocked);
        self::assertStringNotContainsString('Plex', $result->summary());
    }

    public function testDefaultIsLeaveAsIs(): void
    {
        $this->service(new FakePlexClient([$this->movies], ['1' => [$this->solaris]]))
            ->import(['1'], [PlexMediaType::Movie]);

        self::assertSame([], $this->writer->locked);
    }

    public function testManualLockCoversSkippedAndDownloadedItems(): void
    {
        $result = $this->secondRun(ImportLock::LockAll);

        self::assertSame(['10', '11'], $this->writer->locked);
        self::assertSame([], $this->writer->unlocked);
        self::assertSame(2, $result->locked());
        self::assertStringContainsString('Locked 2 in Plex.', $result->summary());
    }

    public function testManualLockOfAnUnchangedLibraryLocksEveryItem(): void
    {
        $plex = new FakePlexClient([$this->movies], ['1' => [$this->solaris]]);
        $this->service($plex)->import(['1'], [PlexMediaType::Movie]);

        $result = $this->service($plex)->import(['1'], [PlexMediaType::Movie], false, ImportLock::LockAll);

        self::assertSame(0, $result->imported());
        self::assertSame(['10'], $this->writer->locked);
    }

    public function testManualUnlockCoversTheSameItems(): void
    {
        $result = $this->secondRun(ImportLock::UnlockAll);

        self::assertSame(['10', '11'], $this->writer->unlocked);
        self::assertSame([], $this->writer->locked);
        self::assertSame(2, $result->unlocked());
        self::assertStringContainsString('Unlocked 2 in Plex.', $result->summary());
    }

    public function testScheduledLockCoversOnlyDownloadedItems(): void
    {
        $result = $this->secondRun(ImportLock::LockDownloaded);

        self::assertSame(['11'], $this->writer->locked, 'the unchanged poster must be left alone');
        self::assertSame(1, $result->locked());
    }

    public function testScheduledLockOnAQuietRunSendsNothing(): void
    {
        $plex = new FakePlexClient([$this->movies], ['1' => [$this->solaris]]);
        $this->service($plex)->import(['1'], [PlexMediaType::Movie]);

        $result = $this->service($plex)->import(['1'], [PlexMediaType::Movie], false, ImportLock::LockDownloaded);

        self::assertSame(1, $result->skipped());
        self::assertSame([], $this->writer->locked);
        self::assertStringNotContainsString('Plex', $result->summary());
    }

    public function testFailedItemIsNeverLocked(): void
    {
        $plex = new FakePlexClient([$this->movies], ['1' => [$this->solaris, $this->stalker]], failingKeys: ['11']);

        foreach ([ImportLock::LockAll, ImportLock::LockDownloaded] as $lock) {
            $this->writer->locked = [];
            $this->service($plex)->import(['1'], [PlexMediaType::Movie], true, $lock);
            self::assertNotContains('11', $this->writer->locked, $lock->name);
        }
        $this->service($plex)->import(['1'], [PlexMediaType::Movie], true, ImportLock::UnlockAll);
        self::assertNotContains('11', $this->writer->unlocked);
    }

    public function testRefusedLockLeavesTheImportStandingAndCarriesOn(): void
    {
        $this->writer->refuse = ['10'];

        $result = $this->secondRun(ImportLock::LockAll);

        self::assertSame(1, $result->skipped(), 'Solaris still counts as skipped');
        self::assertSame(1, $result->imported(), 'Stalker still counts as imported');
        self::assertSame(0, $result->failed());
        self::assertSame(['11'], $this->writer->locked, 'the next item is still locked');
        self::assertSame(1, $result->lockFailed());
        self::assertStringContainsString('1 could not be locked in Plex.', $result->summary());
    }

    public function testRefusedUnlockIsReportedAsAnUnlock(): void
    {
        $this->writer->refuse = ['10'];

        $result = $this->secondRun(ImportLock::UnlockAll);

        self::assertSame(1, $result->unlockFailed());
        self::assertSame(0, $result->lockFailed());
        self::assertStringContainsString('1 could not be unlocked in Plex.', $result->summary());
    }

    public function testExcludedLibraryIsNeverLocked(): void
    {
        $kids = new PlexLibrary('3', 'Kids', 'movie');
        $cars = new PlexItem('30', PlexMediaType::Movie, 'Cars', 2006, '/t/30', 'Kids');
        $plex = new FakePlexClient([$kids], ['3' => [$cars]], excluded: ['Kids']);

        $this->service($plex)->import(['3'], [PlexMediaType::Movie], false, ImportLock::LockAll);

        self::assertSame([], $this->writer->locked);
    }

    public function testLockWithoutAWriterIsRefusedRatherThanIgnored(): void
    {
        $service = new ImportService(
            new FakePlexClient([$this->movies], ['1' => [$this->solaris]]),
            $this->storage,
            $this->items,
            $this->libraries,
        );

        $this->expectException(LogicException::class);
        $service->import(['1'], [PlexMediaType::Movie], false, ImportLock::LockAll);
    }

    public function testFormValueMapping(): void
    {
        self::assertSame(ImportLock::LockAll, ImportLock::fromFormValue('lock'));
        self::assertSame(ImportLock::UnlockAll, ImportLock::fromFormValue('unlock'));
        self::assertSame(ImportLock::None, ImportLock::fromFormValue('leave'));
        self::assertSame(ImportLock::None, ImportLock::fromFormValue(null));
        self::assertSame(ImportLock::None, ImportLock::fromFormValue('LOCK'));
        self::assertSame(ImportLock::None, ImportLock::fromFormValue(['lock']));
    }
}
