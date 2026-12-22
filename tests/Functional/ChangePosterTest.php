<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Auth\CsrfMiddleware;
use App\Database\Database;
use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexClient;
use App\Plex\PlexException;
use App\Plex\PlexMediaType;
use App\Plex\PlexPosterWriter;
use App\Poster\Source\PosterCandidate;
use App\Poster\Source\PosterQuery;
use App\Poster\Source\PosterSearchOutcome;
use App\Poster\Source\PosterSearchResult;
use App\Poster\Source\PosterSetReference;
use App\Poster\Source\PosterSetType;
use App\Poster\Source\PosterSource;
use App\Support\Flash;
use App\Support\Session\ArraySession;
use App\Support\Session\SessionInterface;
use App\Tests\AppTestCase;
use App\Tests\Support\FakePlexClient;
use App\Tests\Support\FakePlexPosterWriter;
use App\Tests\Support\FakePosterSource;
use App\Tests\Support\MakesImages;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Response;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ChangePosterTest extends AppTestCase
{
    use MakesImages;

    private string $postersDir;
    private string $dataDir;

    protected function setUp(): void
    {
        $this->postersDir = $this->makeTempDir();
        mkdir($this->postersDir . '/movies');
        $this->dataDir = $this->makeTempDir();

        file_put_contents($this->postersDir . '/movies/Solaris.jpg', $this->pngBytes(5, 5));
        $repo = new PlexItemRepository(new Database($this->dataDir . '/marquee.sqlite'));
        $repo->upsert(new PlexItemRecord(
            '10',
            'movie',
            'movies',
            'Movies',
            'Solaris',
            'Solaris.jpg',
            time(),
            '1',
            year: 1972,
        ));
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->postersDir);
        $this->removeDir($this->dataDir);
    }

    public function testChangeFromUrlReplacesAndPushes(): void
    {
        $writer = new FakePlexPosterWriter();
        $http = $this->createMock(ClientInterface::class);
        $http->method('request')->willReturn(new Response(200, [], $this->pngBytes(2, 3)));

        $app = $this->makeSignedInApp(
            [
                'POSTERS_DIR' => $this->postersDir,
                'DATA_DIR' => $this->dataDir,
            ],
            [
                ClientInterface::class => static fn (): ClientInterface => $http,
                PlexPosterWriter::class => static fn (): PlexPosterWriter => $writer,
            ],
        );

        $response = $this->postForm($app, '/library/movies/change/url', [
            'filename' => 'Solaris.jpg',
            'url' => 'https://example.com/p.png',
        ]);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame($this->pngBytes(2, 3), file_get_contents($this->postersDir . '/movies/Solaris.jpg'));
        self::assertSame(['10'], $writer->uploaded);
    }

    /**
     * A change writes the file first and pushes to Plex second, so a poster
     * whose Plex item is gone is stored locally and then rejected remotely. That
     * is not a failed change — the new image is on disk — and reporting it as one
     * left the gallery showing the old poster under a message about the new one
     * until the user reloaded by hand.
     *
     * The level is what the client reads to decide whether it has a card to
     * re-render, so the distinction is load-bearing, not cosmetic.
     */
    public function testChangeThatCannotReachPlexStillStoresThePoster(): void
    {
        $writer = new class () implements PlexPosterWriter {
            public function uploadPoster(string $ratingKey, string $imageBytes): void
            {
                throw PlexException::itemNotFound();
            }

            public function selectPoster(string $ratingKey, string $posterKey): void
            {
                throw PlexException::itemNotFound();
            }

            public function lockPoster(string $ratingKey): void
            {
            }

            public function unlockPoster(string $ratingKey): void
            {
            }

            public function removeOverlayLabel(string $sectionKey, int $plexType, string $ratingKey): void
            {
            }
        };
        $http = $this->createMock(ClientInterface::class);
        $http->method('request')->willReturn(new Response(200, [], $this->pngBytes(2, 3)));

        $app = $this->makeSignedInApp(
            [
                'POSTERS_DIR' => $this->postersDir,
                'DATA_DIR' => $this->dataDir,
            ],
            [
                ClientInterface::class => static fn (): ClientInterface => $http,
                PlexPosterWriter::class => static fn (): PlexPosterWriter => $writer,
            ],
        );

        $response = $this->postForm($app, '/library/movies/change/url', [
            'filename' => 'Solaris.jpg',
            'url' => 'https://example.com/p.png',
        ]);

        self::assertSame(302, $response->getStatusCode());
        // The whole point: the new image really is stored.
        self::assertSame($this->pngBytes(2, 3), file_get_contents($this->postersDir . '/movies/Solaris.jpg'));

        // Reported as a warning, not an error — and the Plex reason survives,
        // because that is what tells the user this is an orphan rather than a
        // server they should go and fix.
        $body = (string) $this->get($app, '/library/movies')->getBody();
        self::assertStringContainsString('alert--warning', $body);
        self::assertStringContainsString('Poster updated, but it could not be sent to Plex.', $body);
        self::assertStringContainsString('the poster may be orphaned', $body);
        self::assertStringNotContainsString('alert--error', $body);
    }

    private function fakeSource(PosterSearchResult $result): FakePosterSource
    {
        return new FakePosterSource($result);
    }

    /**
     * @return array{sections: list<array{label: string, posters: list<array{url: string, thumb: string, page: string|null, attributionRequired: bool, creator: string|null, set: array{id: int, type: string}|null}>}>, error: string|null, partial: bool}
     */
    private function findPosters(FakePosterSource $source): array
    {
        $app = $this->makeSignedInApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            [PosterSource::class => static fn (): PosterSource => $source],
        );

        $response = $this->get($app, '/library/movies/find-posters?filename=Solaris.jpg');
        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string) $response->getBody(), true);
        self::assertIsArray($payload);

        /** @var array{sections: list<array{label: string, posters: list<array{url: string, thumb: string, page: string|null, attributionRequired: bool, creator: string|null, set: array{id: int, type: string}|null}>}>, error: string|null, partial: bool} $payload */
        return $payload;
    }

    /**
     * Every candidate across every section, in the order the page will show
     * them.
     *
     * @param array{sections: list<array{label: string, posters: list<array{url: string, thumb: string, page: string|null, attributionRequired: bool, creator: string|null, set: array{id: int, type: string}|null}>}>, error: string|null, partial: bool} $payload
     *
     * @return list<array{url: string, thumb: string, page: string|null, attributionRequired: bool, creator: string|null, set: array{id: int, type: string}|null}>
     */
    private function allPosters(array $payload): array
    {
        $posters = [];
        foreach ($payload['sections'] as $section) {
            foreach ($section['posters'] as $poster) {
                $posters[] = $poster;
            }
        }

        return $posters;
    }

    public function testFindPostersReturnsCandidatesAsObjects(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([
            new PosterCandidate('https://img/a.jpg', thumb: 'https://img/a-t.jpg', source: 'tmdb'),
            new PosterCandidate('https://img/b.jpg', source: 'fanart.tv'),
        ]));

        $payload = $this->findPosters($source);

        self::assertNull($payload['error']);
        self::assertFalse($payload['partial']);
        self::assertSame([
            [
                'label' => 'TMDB',
                'posters' => [['url' => 'https://img/a.jpg', 'thumb' => 'https://img/a-t.jpg', 'page' => null, 'attributionRequired' => false, 'creator' => null, 'set' => null]],
            ],
            [
                'label' => 'fanart.tv',
                // No thumb from fanart.tv, so the grid image falls back to the full URL.
                'posters' => [['url' => 'https://img/b.jpg', 'thumb' => 'https://img/b.jpg', 'page' => null, 'attributionRequired' => false, 'creator' => null, 'set' => null]],
            ],
        ], $payload['sections']);
    }

    /**
     * The section order is what makes the tab's shape the same from one poster to
     * the next, so it is pinned against a source that returns them in another
     * order entirely.
     */
    public function testFindPostersSectionsAreOrderedTmdbThenTheTvdbThenFanartThenTvmazeThenMediux(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([
            new PosterCandidate('https://img/mediux.jpg', source: 'mediux', creator: 'Ikonok'),
            new PosterCandidate('https://img/tvmaze.jpg', source: 'tvmaze'),
            new PosterCandidate('https://img/fanart.jpg', source: 'fanart.tv'),
            new PosterCandidate('https://img/tvdb.jpg', source: 'thetvdb'),
            new PosterCandidate('https://img/tmdb.jpg', source: 'tmdb'),
        ]));

        $payload = $this->findPosters($source);

        self::assertSame(
            ['TMDB', 'TVDB', 'fanart.tv', 'TVmaze', 'Mediux'],
            array_column($payload['sections'], 'label'),
        );
    }

    /**
     * The label is resolved server-side so the page never has to know a provider
     * name — and the slug never reaches it.
     *
     * This is asserted with a whole-poster comparison on purpose. The credit link
     * is driven by `page` alone, and the cheapest way to break that would be to
     * publish `source` "just for the link" — which this fails on, whether or not
     * anyone remembers why.
     */
    public function testFindPostersDoesNotPublishTheSourceSlug(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([
            new PosterCandidate('https://img/a.jpg', source: 'tmdb'),
        ]));

        $payload = $this->findPosters($source);

        self::assertSame(
            ['url' => 'https://img/a.jpg', 'thumb' => 'https://img/a.jpg', 'page' => null, 'attributionRequired' => false, 'creator' => null, 'set' => null],
            $payload['sections'][0]['posters'][0],
        );
    }

    /**
     * Both fields reach the page, and the marking does so for any supplying
     * service.
     *
     * The marked candidate here is attributed to a service this build does not
     * know, so it lands in the trailing "Other" section — and keeps its marking
     * there. That is the whole contract: the poster source decides which of its
     * providers are licensed this way and says so per poster, and Marquee honours
     * the marking without an opinion about who sent it.
     *
     * A credit narrowed to a provider check would still pass on the TVmaze row
     * and fail on the unknown one, which is why the unknown one is here.
     */
    public function testFindPostersPublishesTheMarkingForAnySupplyingService(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([
            new PosterCandidate('https://img/known.jpg', source: 'tvmaze', page: 'https://www.tvmaze.com/shows/169', attributionRequired: true),
            new PosterCandidate('https://img/later.jpg', source: 'some-service-added-later', page: 'https://example.test/credit-me', attributionRequired: true),
            new PosterCandidate('https://img/tmdb.jpg', source: 'tmdb', page: 'https://www.themoviedb.org/tv/1396'),
            new PosterCandidate('https://img/none.jpg', source: 'fanart.tv'),
        ]));

        $posters = $this->allPosters($this->findPosters($source));

        self::assertSame(
            [
                'https://www.themoviedb.org/tv/1396',
                null,
                'https://www.tvmaze.com/shows/169',
                'https://example.test/credit-me',
            ],
            array_column($posters, 'page'),
        );

        // The TMDB candidate carries an address and is NOT marked; both TVmaze
        // and the unrecognised service are. Carrying a page is not the same fact
        // as owing a credit, and this row is what says so.
        self::assertSame(
            [false, false, true, true],
            array_column($posters, 'attributionRequired'),
        );
    }

    /**
     * The name travels whoever supplied the poster, and with or without a page:
     * the page shows it on presence alone, so it has to arrive on the same terms.
     */
    public function testFindPostersPublishesTheCreatorForAnySupplyingService(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([
            new PosterCandidate('https://img/tmdb.jpg', source: 'tmdb', page: 'https://www.themoviedb.org/movie/603'),
            new PosterCandidate('https://img/known.jpg', source: 'mediux', creator: 'Ikonok'),
            new PosterCandidate('https://img/later.jpg', source: 'some-service-added-later', creator: 'tallinex'),
        ]));

        self::assertSame(
            [null, 'Ikonok', 'tallinex'],
            array_column($this->allPosters($this->findPosters($source)), 'creator'),
        );
    }

    public function testFindPostersPublishesTheSetACandidateBelongsTo(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([
            new PosterCandidate('https://img/a.jpg', source: 'mediux', set: new PosterSetReference(53527, PosterSetType::Collection)),
            new PosterCandidate('https://img/b.jpg', source: 'some-service-added-later'),
        ]));

        self::assertSame(
            [['id' => 53527, 'type' => 'collection'], null],
            array_column($this->allPosters($this->findPosters($source)), 'set'),
        );
    }

    /**
     * A film's own set holds one poster, so it is only worth opening for a second
     * copy of that film. Every other kind of set is offered regardless.
     */
    public function testAFilmsOwnSetIsOfferedOnlyWhenThereIsAnotherCopy(): void
    {
        $result = PosterSearchResult::found([
            new PosterCandidate('https://img/a.jpg', set: new PosterSetReference(1, PosterSetType::Movie)),
            new PosterCandidate('https://img/b.jpg', set: new PosterSetReference(2, PosterSetType::Collection)),
        ]);
        $sets = fn (): array => array_column($this->allPosters($this->findPosters($this->fakeSource($result))), 'set');
        $film = ['id' => 1, 'type' => 'movie'];
        $collection = ['id' => 2, 'type' => 'collection'];

        self::assertSame([null, $collection], $sets(), 'no identifier, so no copy can be found');

        $this->storeTmdbId('593');
        self::assertSame([null, $collection], $sets(), 'one copy');

        $this->repository()->upsert(new PlexItemRecord('11', 'movie', 'movies', '4K', 'Solaris', 'Solaris-4K.jpg', 1, tmdbId: '593'));
        self::assertSame([null, $collection], $sets(), 'a copy with no poster on disk cannot be changed');

        file_put_contents($this->postersDir . '/movies/Solaris-4K.jpg', $this->pngBytes(5, 5));
        self::assertSame([$film, $collection], $sets(), 'two copies');
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array{status: string, message: string}
     */
    private function changeAskingForJson(array $overrides, string $url = 'https://example.com/p.png'): array
    {
        $session = new ArraySession();
        $app = $this->makeSignedInApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            $overrides + [SessionInterface::class => static fn (): SessionInterface => $session],
        );
        $request = (new ServerRequestFactory())->createServerRequest('POST', '/library/movies/change/url')
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded');
        $request->getBody()->write(http_build_query([
            'filename' => 'Solaris.jpg',
            'url' => $url,
            CsrfMiddleware::FIELD => $this->csrfToken($app),
        ]));
        $request->getBody()->rewind();

        $response = $app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        self::assertNull(
            (new Flash($session))->pull(),
            'A message queued here would appear later, on a page it has nothing to do with.',
        );

        /** @var array{status: string, message: string} $payload */
        $payload = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);

        return $payload;
    }

    private function imageClient(): ClientInterface
    {
        $http = $this->createMock(ClientInterface::class);
        $http->method('request')->willReturn(new Response(200, [], $this->pngBytes(2, 3)));

        return $http;
    }

    public function testAChangeReportsItsResultAsDataWhenAsked(): void
    {
        $writer = new FakePlexPosterWriter();
        $http = $this->imageClient();

        $result = $this->changeAskingForJson([
            ClientInterface::class => static fn (): ClientInterface => $http,
            PlexPosterWriter::class => static fn (): PlexPosterWriter => $writer,
        ]);

        self::assertSame(['status' => 'changed', 'message' => 'Poster updated and sent to Plex.'], $result);
        self::assertSame(['10'], $writer->uploaded);
    }

    public function testAPosterStoredButNotSentIsReportedAsNeither(): void
    {
        $writer = $this->createMock(PlexPosterWriter::class);
        $writer->method('uploadPoster')->willThrowException(PlexException::itemNotFound());
        $http = $this->imageClient();

        $result = $this->changeAskingForJson([
            ClientInterface::class => static fn (): ClientInterface => $http,
            PlexPosterWriter::class => static fn (): PlexPosterWriter => $writer,
        ]);

        self::assertSame('not_sent', $result['status']);
        self::assertStringContainsString('could not be sent to Plex', $result['message']);
        self::assertSame($this->pngBytes(2, 3), file_get_contents($this->postersDir . '/movies/Solaris.jpg'));
    }

    public function testAFailedChangeIsReportedAsDataAndKeepsTheOldPoster(): void
    {
        $result = $this->changeAskingForJson([], 'not an address');

        self::assertSame('failed', $result['status']);
        self::assertNotSame('', $result['message']);
        self::assertSame($this->pngBytes(5, 5), file_get_contents($this->postersDir . '/movies/Solaris.jpg'));
    }

    public function testFindPostersPassesTheStoredYearAndType(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([new PosterCandidate('https://img/a.jpg')]));
        $this->findPosters($source);

        self::assertInstanceOf(PosterQuery::class, $source->asked);
        self::assertSame('Solaris', $source->asked->title);
        self::assertSame(PlexMediaType::Movie, $source->asked->mediaType);
        self::assertSame(1972, $source->asked->year);
        self::assertNull($source->asked->seasonNumber);
    }

    private function repository(): PlexItemRepository
    {
        return new PlexItemRepository(new Database($this->dataDir . '/marquee.sqlite'));
    }

    /**
     * Re-record the Solaris mapping with a given TMDB id and a fixed, old
     * `updatedAt`, so a later write to the row is visible as a change to it.
     *
     * The year is a parameter because it decides whether a correction is
     * well-founded: a search that sends one can separate works sharing a title,
     * and a search that does not cannot.
     */
    private function storeTmdbId(?string $tmdbId, ?int $year = 1972): void
    {
        $this->repository()->upsert(new PlexItemRecord(
            '10',
            'movie',
            'movies',
            'Movies',
            'Solaris',
            'Solaris.jpg',
            1000,
            '1',
            year: $year,
            tmdbId: $tmdbId,
        ));
    }

    private function storedRecord(): PlexItemRecord
    {
        $record = $this->repository()->findByFilename('movies', 'Solaris.jpg');
        self::assertInstanceOf(PlexItemRecord::class, $record);

        return $record;
    }

    public function testFindPostersSendsTheRecordedTmdbId(): void
    {
        $this->storeTmdbId('603');
        $source = $this->fakeSource(PosterSearchResult::found([new PosterCandidate('https://img/a.jpg')]));
        $this->findPosters($source);

        self::assertInstanceOf(PosterQuery::class, $source->asked);
        self::assertSame('603', $source->asked->tmdbId);
    }

    public function testFindPostersSendsNoIdWhenNoneIsRecorded(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([new PosterCandidate('https://img/a.jpg')]));
        $this->findPosters($source);

        self::assertInstanceOf(PosterQuery::class, $source->asked);
        self::assertNull($source->asked->tmdbId);
    }

    public function testStaleTmdbIdIsReplacedByTheMatchedOne(): void
    {
        $this->storeTmdbId('111');
        $source = $this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg')],
            correctedTmdbId: '603',
        ));

        $this->findPosters($source);

        $record = $this->storedRecord();
        self::assertSame('603', $record->tmdbId);
        self::assertGreaterThan(1000, $record->updatedAt);
        self::assertSame('Solaris', $record->title, 'only the id changes');
        self::assertSame(1972, $record->year);
    }

    /**
     * The correction used to rebuild the record from a list of fields that left
     * these two out, so the item dropped out of Related posters until the next
     * import.
     */
    public function testCorrectionKeepsTheShowTitleAndSetLinks(): void
    {
        $this->repository()->upsert(new PlexItemRecord(
            '10',
            'movie',
            'movies',
            'Movies',
            'Solaris',
            'Solaris.jpg',
            1000,
            '1',
            year: 1972,
            tmdbId: '111',
            parentTitle: 'A Show',
            setKeys: ['900', '901'],
        ));

        $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg')],
            correctedTmdbId: '603',
        )));

        $record = $this->storedRecord();
        self::assertSame('603', $record->tmdbId);
        self::assertSame('A Show', $record->parentTitle);
        self::assertSame(['900', '901'], $record->setKeys);
    }

    public function testCorrectedItemSendsTheCorrectedIdOnTheNextSearch(): void
    {
        $this->storeTmdbId('111');
        $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg')],
            correctedTmdbId: '603',
        )));

        $next = $this->fakeSource(PosterSearchResult::found([new PosterCandidate('https://img/a.jpg')]));
        $this->findPosters($next);

        self::assertInstanceOf(PosterQuery::class, $next->asked);
        self::assertSame('603', $next->asked->tmdbId);
    }

    public function testNoCorrectionLeavesTheRecordUntouched(): void
    {
        $this->storeTmdbId('603');
        $this->findPosters($this->fakeSource(
            PosterSearchResult::found([new PosterCandidate('https://img/a.jpg')]),
        ));

        $record = $this->storedRecord();
        self::assertSame('603', $record->tmdbId);
        self::assertSame(1000, $record->updatedAt, 'the row was not written to');
    }

    public function testAMissingIdIsNeverFilledInFromASearch(): void
    {
        $this->storeTmdbId(null);
        $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg')],
            correctedTmdbId: '603',
        )));

        $record = $this->storedRecord();
        self::assertNull(
            $record->tmdbId,
            'an item with no id keeps searching by title, which re-resolves every time',
        );
        self::assertSame(1000, $record->updatedAt);
    }

    /**
     * Replacing a stale id is safe only while the replacement is well-founded.
     * With no year the source's title fallback scores two same-titled works
     * identically and popularity picks between them, so the matched id is a
     * guess — and writing a guess is the one move that cannot be undone, since
     * a wrong-but-valid id resolves cleanly forever.
     */
    public function testCorrectionIsRefusedWhenTheSearchCouldNotDisambiguate(): void
    {
        $this->storeTmdbId('111', year: null);
        $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg')],
            correctedTmdbId: '603',
        )));

        $record = $this->storedRecord();
        self::assertSame('111', $record->tmdbId, 'the stale id is kept rather than replaced by a guess');
        self::assertSame(1000, $record->updatedAt, 'the row was not written to');
    }

    /**
     * The point of refusing: a stale id keeps failing to resolve, so the
     * mismatch is detected again and the item stays repairable. Writing the
     * guess is what would have made it permanent.
     */
    public function testARefusedCorrectionLeavesTheItemDetectable(): void
    {
        $this->storeTmdbId('111', year: null);
        $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg')],
            correctedTmdbId: '603',
        )));

        $next = $this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg')],
            correctedTmdbId: '603',
        ));
        $this->findPosters($next);

        self::assertInstanceOf(PosterQuery::class, $next->asked);
        self::assertSame('111', $next->asked->tmdbId, 'the same stale id goes out again, so the mismatch recurs');
    }

    /**
     * A refusal is as silent as a correction: it is a decision about a cached
     * fact, not something the user asked about or can act on.
     */
    public function testARefusedCorrectionDoesNotChangeWhatTheUserSees(): void
    {
        $this->storeTmdbId('111', year: null);
        $refused = $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg', source: 'tmdb')],
            correctedTmdbId: '603',
        )));

        $this->storeTmdbId('111', year: null);
        $plain = $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg', source: 'tmdb')],
        )));

        self::assertSame($plain, $refused, 'a refusal is silent; nothing about it reaches the user');
    }

    public function testCorrectionDoesNotChangeWhatTheUserSees(): void
    {
        $this->storeTmdbId('111');
        $corrected = $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg', source: 'tmdb')],
            correctedTmdbId: '603',
        )));

        $this->storeTmdbId('603');
        $plain = $this->findPosters($this->fakeSource(PosterSearchResult::found(
            [new PosterCandidate('https://img/a.jpg', source: 'tmdb')],
        )));

        self::assertSame($plain, $corrected, 'a correction is silent; it is a repair, not a message');
    }

    /**
     * Each outcome has to say something different: the old contract collapsed
     * every one of these into "No posters found for this title."
     */
    public function testEachOutcomeProducesItsOwnMessage(): void
    {
        $messages = [];
        foreach (PosterSearchOutcome::cases() as $outcome) {
            $result = $outcome->hasCandidates()
                ? new PosterSearchResult($outcome, [new PosterCandidate('https://img/a.jpg')])
                : PosterSearchResult::failed($outcome);

            $payload = $this->findPosters($this->fakeSource($result));

            if ($outcome === PosterSearchOutcome::Ok) {
                self::assertNull($payload['error'], 'a clean success says nothing');

                continue;
            }

            self::assertIsString($payload['error'], $outcome->name . ' needs a message');
            $messages[$outcome->name] = $payload['error'];
        }

        self::assertCount(
            count($messages),
            array_unique(array_values($messages)),
            'every outcome must be distinguishable to the user',
        );
    }

    /**
     * A found-but-empty title reads as a complete sentence: the trailing "for it"
     * dangled off a subject the reader has to reconstruct.
     */
    public function testNoArtworkMessageIsSelfContained(): void
    {
        $payload = $this->findPosters(
            $this->fakeSource(PosterSearchResult::failed(PosterSearchOutcome::NoArtwork)),
        );

        self::assertSame('This title was found, but no posters are available.', $payload['error']);
    }

    public function testPartialShowsCandidatesAlongsideItsWarning(): void
    {
        $result = new PosterSearchResult(
            PosterSearchOutcome::Partial,
            [new PosterCandidate('https://img/a.jpg')],
        );

        $payload = $this->findPosters($this->fakeSource($result));

        self::assertTrue($payload['partial']);
        self::assertIsString($payload['error']);
        self::assertCount(1, $this->allPosters($payload), 'a partial result still has candidates to show');
    }

    public function testFailedSearchLeavesThePosterUnchanged(): void
    {
        $before = (string) file_get_contents($this->postersDir . '/movies/Solaris.jpg');

        foreach ([PosterSearchOutcome::NoMatch, PosterSearchOutcome::Unavailable, PosterSearchOutcome::RateLimited] as $outcome) {
            $payload = $this->findPosters($this->fakeSource(PosterSearchResult::failed($outcome)));

            self::assertSame([], $payload['sections']);
            self::assertSame(
                $before,
                (string) file_get_contents($this->postersDir . '/movies/Solaris.jpg'),
                $outcome->name . ' must not touch the stored poster',
            );
        }
    }

    public function testUnlinkedPosterIsReportedWithoutSearching(): void
    {
        $source = $this->fakeSource(PosterSearchResult::found([new PosterCandidate('https://img/a.jpg')]));

        $app = $this->makeSignedInApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            [PosterSource::class => static fn (): PosterSource => $source],
        );

        $response = $this->get($app, '/library/movies/find-posters?filename=NotLinked.jpg');
        $payload = json_decode((string) $response->getBody(), true);

        self::assertIsArray($payload);
        self::assertSame([], $payload['sections']);
        self::assertSame('This poster is not linked to a Plex item.', $payload['error']);
        self::assertNull($source->asked, 'an unlinked poster has nothing to search for');
    }

    public function testSendToPlexPushesStoredPoster(): void
    {
        $writer = new FakePlexPosterWriter();

        $app = $this->makeSignedInApp(
            [
                'POSTERS_DIR' => $this->postersDir,
                'DATA_DIR' => $this->dataDir,
            ],
            [PlexPosterWriter::class => static fn (): PlexPosterWriter => $writer],
        );

        $response = $this->postForm($app, '/library/movies/send-to-plex', ['filename' => 'Solaris.jpg']);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame(['10'], $writer->uploaded);
        self::assertSame(['10'], $writer->locked);
    }

    public function testFetchFromPlexReplacesLocal(): void
    {
        $app = $this->makeSignedInApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            [PlexClient::class => static fn (): PlexClient => new FakePlexClient()],
        );

        $response = $this->postForm($app, '/library/movies/fetch-from-plex', ['filename' => 'Solaris.jpg']);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame($this->pngBytes(2, 3), file_get_contents($this->postersDir . '/movies/Solaris.jpg'));
    }
}
