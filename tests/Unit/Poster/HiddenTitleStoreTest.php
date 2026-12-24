<?php

declare(strict_types=1);

namespace App\Tests\Unit\Poster;

use App\Plex\PlexMediaType;
use App\Poster\Wall\HiddenTitle;
use App\Poster\Wall\HiddenTitlesNotStored;
use App\Poster\Wall\HiddenTitleStore;
use App\Tests\Support\MakesImages;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

final class HiddenTitleStoreTest extends TestCase
{
    use MakesImages;

    private string $dir;
    private TestHandler $log;

    protected function setUp(): void
    {
        $this->dir = $this->makeTempDir();
        $this->log = new TestHandler();
    }

    protected function tearDown(): void
    {
        @chmod($this->dir, 0o777);
        $this->removeDir($this->dir);
    }

    private function store(?string $dir = null): HiddenTitleStore
    {
        return new HiddenTitleStore($dir ?? $this->dir, new Logger('test', [$this->log]));
    }

    private function movie(string $key, ?string $tmdbId = null, string $title = 'Solaris (1972)'): HiddenTitle
    {
        return new HiddenTitle($key, PlexMediaType::Movie, $tmdbId, $title);
    }

    private function path(): string
    {
        return $this->dir . '/wall-hidden.json';
    }

    /**
     * What a later request would read.
     *
     * @return list<string>
     */
    private function storedKeys(): array
    {
        return array_map(static fn (HiddenTitle $t): string => $t->ratingKey, $this->store()->titles()->all());
    }

    public function testNothingIsHiddenWithoutAFile(): void
    {
        self::assertTrue($this->store()->titles()->isEmpty());
        self::assertFalse($this->log->hasWarningRecords());
    }

    public function testAnAddedTitleIsReadBackWhole(): void
    {
        $title = new HiddenTitle('10', PlexMediaType::Show, '603', 'Amélie & friends');
        $store = $this->store();
        $store->add([$title]);

        self::assertEquals([$title], $store->titles()->all(), 'the store that wrote it sees it');
        self::assertEquals([$title], $this->store()->titles()->all(), 'and so does the next request');
    }

    public function testTheFileIsReadableOnlyByItsOwner(): void
    {
        $this->store()->add([$this->movie('10')]);

        self::assertSame(0o600, fileperms($this->path()) & 0o777);
        self::assertSame([], glob($this->dir . '/.wall-hidden*'), 'no temporary file is left behind');
    }

    public function testRemoving(): void
    {
        $this->store()->add([$this->movie('10'), $this->movie('11')]);
        $this->store()->remove([$this->movie('10')]);

        self::assertSame(['11'], $this->storedKeys());
    }

    /**
     * Two requests that each read the list before the other wrote. Writing back
     * what was first read would drop the other's title.
     */
    public function testTwoStoresWritingInTurnKeepBothChanges(): void
    {
        $first = $this->store();
        $second = $this->store();
        $first->titles();
        $second->titles();

        $first->add([$this->movie('10')]);
        $second->add([$this->movie('11')]);
        $first->add([$this->movie('12')]);

        self::assertSame(['10', '11', '12'], $this->storedKeys());
    }

    public function testADamagedFileHidesNothingAndIsLogged(): void
    {
        file_put_contents($this->path(), '{"hidden": [{"rating_k');

        self::assertTrue($this->store()->titles()->isEmpty());
        self::assertTrue($this->log->hasWarningRecords());
    }

    public function testADamagedFileIsSetAsideByTheNextChange(): void
    {
        file_put_contents($this->path(), 'not json');

        $this->store()->add([$this->movie('10')]);

        self::assertSame(['10'], $this->storedKeys());
        $aside = glob($this->path() . '.damaged-*') ?: [];
        self::assertCount(1, $aside);
        self::assertSame('not json', file_get_contents($aside[0]));
    }

    public function testOneUnusableEntryCostsOnlyItself(): void
    {
        file_put_contents($this->path(), json_encode(['hidden' => [
            $this->movie('10')->toArray(),
            ['rating_key' => '', 'type' => 'movie'],
            ['rating_key' => '12', 'type' => 'album'],
        ]]));

        self::assertSame(['10'], $this->storedKeys());

        $this->store()->add([$this->movie('13')]);

        self::assertSame(['10', '13'], $this->storedKeys());
        self::assertCount(1, glob($this->path() . '.damaged-*') ?: [], 'the original is still kept');
    }

    /**
     * A directory that cannot exist, because a file is in its way, rather than
     * one without permission: this holds when the tests run as root.
     */
    public function testAFailedWriteIsReportedAndChangesNothing(): void
    {
        file_put_contents($this->dir . '/file', '');
        $store = $this->store($this->dir . '/file/data');

        try {
            $store->add([$this->movie('10')]);
            self::fail('A write that failed must be reported.');
        } catch (HiddenTitlesNotStored) {
            self::assertTrue($store->titles()->isEmpty(), 'and the title must not read as hidden');
            self::assertTrue($this->log->hasErrorRecords());
        }
    }

    public function testAnUnwritableDirectoryIsReported(): void
    {
        $this->store()->add([$this->movie('10')]);
        chmod($this->dir, 0o555);
        if (is_writable($this->dir)) {
            self::markTestSkipped('Running as root, where permissions do not apply.');
        }

        try {
            $this->store()->add([$this->movie('11')]);
            self::fail('A write that failed must be reported.');
        } catch (HiddenTitlesNotStored) {
            self::assertSame(['10'], $this->storedKeys());
        }
    }
}
