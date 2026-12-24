<?php

declare(strict_types=1);

namespace App\Tests\Unit\Poster;

use App\Database\Database;
use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexMediaType;
use App\Plex\PlexSession;
use App\Plex\PlexSessionType;
use App\Poster\Wall\HiddenTitle;
use App\Poster\Wall\HiddenTitleStore;
use App\Poster\Wall\NowPlayingService;
use App\Poster\Wall\StreamToken;
use App\Poster\Wall\WallVisibility;
use App\Tests\Support\FakePlexClient;
use App\Tests\Support\MakesImages;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class NowPlayingServiceTest extends TestCase
{
    use MakesImages;

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = $this->makeTempDir();
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->dir);
    }

    private function items(): PlexItemRepository
    {
        return new PlexItemRepository(new Database($this->dir . '/marquee.sqlite'));
    }

    private function hide(PlexMediaType $type, string $key, ?string $tmdbId = null): void
    {
        (new HiddenTitleStore($this->dir, new NullLogger()))->add([new HiddenTitle($key, $type, $tmdbId, 'Hidden')]);
    }

    public function testAHiddenMovieIsDroppedAndAnotherStreamKept(): void
    {
        $this->hide(PlexMediaType::Movie, '10');

        $tiles = $this->service([
            new PlexSession(PlexSessionType::Movie, 'Dune', 'jereme', false, '/t/1', ratingKey: '10'),
            new PlexSession(PlexSessionType::Movie, 'Solaris', 'kim', false, '/t/2', ratingKey: '11'),
        ])->tiles();

        self::assertSame(['Solaris'], array_map(static fn ($t): string => $t->title, $tiles));
    }

    public function testAnEpisodeOfAHiddenShowIsDropped(): void
    {
        $this->hide(PlexMediaType::Show, '20');

        self::assertSame([], $this->service([
            new PlexSession(PlexSessionType::Episode, 'Pilot', 'kim', false, '/t/s', 'A Show', 1, 1, ratingKey: '20'),
        ])->tiles());
    }

    /**
     * A second copy is recognised through our record of it. One that was never
     * imported has no record, so only its own rating key can match.
     */
    public function testAnotherCopyIsRecognisedOnlyOnceImported(): void
    {
        $this->hide(PlexMediaType::Movie, '10', '438631');
        $playing = [new PlexSession(PlexSessionType::Movie, 'Dune', 'jereme', false, '/t/1', ratingKey: '99')];

        self::assertCount(1, $this->service($playing)->tiles());

        $this->items()->upsert(new PlexItemRecord('99', 'movie', 'movies', '4K', 'Dune', 'd.png', 1, tmdbId: '438631'));
        self::assertSame([], $this->service($playing)->tiles());
    }

    public function testAnItemNeverImportedIsMatchedByRatingKey(): void
    {
        $this->hide(PlexMediaType::Movie, '10');

        self::assertNull($this->items()->findByRatingKey('10'));
        self::assertSame([], $this->service([
            new PlexSession(PlexSessionType::Movie, 'Dune', 'jereme', false, '/t/1', ratingKey: '10'),
        ])->tiles());
    }

    public function testLiveTvIsAlwaysKept(): void
    {
        $this->hide(PlexMediaType::Show, '20');

        self::assertCount(1, $this->service([
            new PlexSession(PlexSessionType::LiveTv, 'SportsCenter', 'guest', true, ratingKey: '20'),
        ])->tiles());
    }

    /**
     * @param list<PlexSession> $sessions
     */
    private function service(array $sessions, bool $configured = true): NowPlayingService
    {
        $client = new FakePlexClient(configured: $configured, sessions: $sessions);

        return new NowPlayingService($client, new StreamToken('secret'), new WallVisibility(
            new HiddenTitleStore($this->dir, new NullLogger()),
            $this->items(),
        ));
    }

    public function testDropsMusicSessions(): void
    {
        $tiles = $this->service([
            new PlexSession(PlexSessionType::Music, 'A Song', 'dj', false),
            new PlexSession(PlexSessionType::Movie, 'Dune', 'jereme', false, '/t/1', year: 2021),
        ])->tiles();

        self::assertCount(1, $tiles);
        self::assertSame('Dune', $tiles[0]->title);
        self::assertSame('2021 · Movie', $tiles[0]->detail);
        self::assertSame('jereme', $tiles[0]->user);
        self::assertFalse($tiles[0]->live);
    }

    public function testKeepsTwoSessionsOfTheSameTitleAsSeparateTiles(): void
    {
        $tiles = $this->service([
            new PlexSession(PlexSessionType::Movie, 'Dune', 'jereme', false, '/t/1', year: 2021),
            new PlexSession(PlexSessionType::Movie, 'Dune', 'kim', false, '/t/1', year: 2021),
        ])->tiles();

        self::assertCount(2, $tiles);
        self::assertSame('jereme', $tiles[0]->user);
        self::assertSame('kim', $tiles[1]->user);
    }

    public function testEpisodeUsesShowTitleAndEpisodeDetail(): void
    {
        $tiles = $this->service([
            new PlexSession(
                PlexSessionType::Episode,
                'Free Churro',
                'kim',
                false,
                '/t/show',
                grandparentTitle: 'BoJack Horseman',
                seasonNumber: 6,
                episodeNumber: 6,
            ),
        ])->tiles();

        self::assertSame('BoJack Horseman', $tiles[0]->title);
        self::assertSame('S06E06 · Free Churro', $tiles[0]->detail);
    }

    public function testLiveTvTileIsFlaggedAndUsesPlaceholderToken(): void
    {
        $tiles = $this->service([
            new PlexSession(PlexSessionType::LiveTv, 'SportsCenter', 'guest', true, grandparentTitle: 'ESPN'),
        ])->tiles();

        self::assertTrue($tiles[0]->live);
        self::assertSame('SportsCenter', $tiles[0]->title);
        self::assertSame('ESPN · Live TV', $tiles[0]->detail);
        self::assertSame('/wall/stream-poster/' . StreamToken::LIVE, $tiles[0]->posterUrl);
    }

    /**
     * The wall must never mint a token the poster proxy is bound to refuse, so
     * a thumb that is not a Plex path falls back to the placeholder.
     */
    public function testNonPlexThumbFallsBackToThePlaceholderToken(): void
    {
        $tiles = $this->service([
            new PlexSession(
                PlexSessionType::Episode,
                'Evening News',
                'jereme',
                false,
                'https://tuner.example/api/programs/abc/artwork/poster',
                grandparentTitle: 'Channel 4',
            ),
        ])->tiles();

        self::assertSame('/wall/stream-poster/' . StreamToken::LIVE, $tiles[0]->posterUrl);
        self::assertSame('Channel 4', $tiles[0]->title);
    }

    public function testNoTilesWhenPlexUnconfigured(): void
    {
        self::assertSame([], $this->service([
            new PlexSession(PlexSessionType::Movie, 'Dune', 'jereme', false, '/t/1'),
        ], configured: false)->tiles());
    }
}
