<?php

declare(strict_types=1);

namespace App\Tests\Unit\Poster;

use App\Database\Database;
use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexMediaType;
use App\Poster\PosterCategory;
use App\Poster\Wall\HiddenTitle;
use App\Poster\Wall\HiddenTitleStore;
use App\Poster\Wall\WallVisibility;
use App\Tests\Support\MakesImages;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class WallVisibilityTest extends TestCase
{
    use MakesImages;

    private string $dir;
    private PlexItemRepository $items;
    private WallVisibility $visibility;

    protected function setUp(): void
    {
        $this->dir = $this->makeTempDir();
        $this->items = new PlexItemRepository(new Database($this->dir . '/marquee.sqlite'));
        $this->visibility = new WallVisibility(new HiddenTitleStore($this->dir, new NullLogger()), $this->items);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->dir);
    }

    private function hide(string $key, PlexMediaType $type, ?string $tmdbId, string $title = 'A title'): void
    {
        $this->visibility->hide([new HiddenTitle($key, $type, $tmdbId, $title)]);
    }

    public function testARatingKeyMatchIsEnough(): void
    {
        $this->hide('10', PlexMediaType::Movie, '603');

        self::assertTrue($this->visibility->isHidden(PlexMediaType::Movie, '10', null));
        self::assertTrue($this->visibility->isHidden(PlexMediaType::Movie, '10', '999'), 'a corrected match stays hidden');
        self::assertFalse($this->visibility->isHidden(PlexMediaType::Movie, '11', null));
    }

    public function testATmdbMatchUnderAnotherRatingKeyIsEnough(): void
    {
        $this->hide('10', PlexMediaType::Movie, '603');

        self::assertTrue($this->visibility->isHidden(PlexMediaType::Movie, '77', '603'));
    }

    public function testAMovieAndAShowSharingATmdbIdAreDifferentTitles(): void
    {
        $this->hide('10', PlexMediaType::Movie, '603');

        self::assertFalse($this->visibility->isHidden(PlexMediaType::Show, '20', '603'));
    }

    public function testTwoTitlesWithoutATmdbIdAreNotTheSame(): void
    {
        $this->hide('10', PlexMediaType::Movie, null);

        self::assertTrue($this->visibility->isHidden(PlexMediaType::Movie, '10', null));
        self::assertFalse($this->visibility->isHidden(PlexMediaType::Movie, '11', null));
    }

    public function testASecondCopyIsNotListedTwice(): void
    {
        $this->hide('10', PlexMediaType::Movie, '603');
        $this->hide('11', PlexMediaType::Movie, '603');

        self::assertCount(1, $this->visibility->hiddenTitles());
    }

    public function testShowingOneCopyClearsEveryMatch(): void
    {
        // Hidden separately before Plex had matched either, so both are listed.
        $this->hide('10', PlexMediaType::Movie, null);
        $this->hide('11', PlexMediaType::Movie, '603');

        $this->visibility->show([new HiddenTitle('10', PlexMediaType::Movie, '603', 'A title')]);

        self::assertSame([], $this->visibility->hiddenTitles());
    }

    public function testShowingFromTheListLeavesTheRest(): void
    {
        $this->hide('10', PlexMediaType::Movie, '603');
        $this->hide('20', PlexMediaType::Show, '603');

        $this->visibility->showListed(['10', 'no-longer-listed']);

        self::assertSame(['20'], array_map(static fn (HiddenTitle $t): string => $t->ratingKey, $this->visibility->hiddenTitles()));
    }

    public function testTheListIsAlphabetical(): void
    {
        $this->hide('1', PlexMediaType::Movie, null, 'solaris');
        $this->hide('2', PlexMediaType::Show, null, 'Severance');
        $this->hide('3', PlexMediaType::Movie, null, 'Alien 10');
        $this->hide('4', PlexMediaType::Movie, null, 'Alien 2');

        self::assertSame(
            ['Alien 2', 'Alien 10', 'Severance', 'solaris'],
            array_map(static fn (HiddenTitle $t): string => $t->title, $this->visibility->hiddenTitles()),
        );
    }

    /**
     * A collection stands for its movies. Another kind of item in the same set is
     * the collection itself, which the wall never shows.
     */
    public function testACollectionStandsForItsRecordedMovies(): void
    {
        $this->items->upsert(new PlexItemRecord('900', 'collection', 'collections', 'Movies', 'MonsterVerse', 'mv.png', 1, setKeys: ['900']));
        $this->items->upsert(new PlexItemRecord('10', 'movie', 'movies', 'Movies', 'Godzilla', 'g.png', 1, year: 2014, tmdbId: '124905', setKeys: ['900']));
        $this->items->upsert(new PlexItemRecord('11', 'movie', 'movies', 'Movies', 'Alien', 'a.png', 1, setKeys: ['901']));

        self::assertEquals(
            [new HiddenTitle('10', PlexMediaType::Movie, '124905', 'Godzilla (2014)')],
            $this->visibility->titlesFor(PosterCategory::Collections, 'mv.png'),
        );
    }

    public function testSeasonsAndUnlinkedPostersStandForNothing(): void
    {
        $this->items->upsert(new PlexItemRecord('30', 'season', 'tv-seasons', 'TV', 'Severance - Season 1', 's.png', 1));

        self::assertSame([], $this->visibility->titlesFor(PosterCategory::TvSeasons, 's.png'));
        self::assertSame([], $this->visibility->titlesFor(PosterCategory::Movies, 'unlinked.png'));
    }
}
