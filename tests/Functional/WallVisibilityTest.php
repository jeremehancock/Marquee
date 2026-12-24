<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Auth\CsrfMiddleware;
use App\Database\Database;
use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexClient;
use App\Plex\PlexItem;
use App\Plex\PlexLibrary;
use App\Plex\PlexMediaType;
use App\Plex\PlexSession;
use App\Plex\PlexSessionType;
use App\Poster\Wall\HiddenTitle;
use App\Poster\Wall\HiddenTitleStore;
use App\Tests\AppTestCase;
use App\Tests\Support\FakePlexClient;
use App\Tests\Support\MakesImages;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\NullLogger;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Hiding a title from the Poster Wall, from the button to the wall.
 *
 * Each app here gets a data directory of its own, because the hidden list
 * outlives an app on purpose and would otherwise carry into the next test.
 */
final class WallVisibilityTest extends AppTestCase
{
    use MakesImages;

    private string $postersDir;
    private string $dataDir;

    protected function setUp(): void
    {
        $this->postersDir = $this->makeTempDir();
        foreach (['movies', 'tv-shows', 'tv-seasons', 'collections'] as $category) {
            mkdir($this->postersDir . '/' . $category);
        }
        $this->dataDir = $this->makeTempDir();

        $this->seed('10', 'movie', 'movies', 'Godzilla', ['900'], '124905');
        $this->seed('11', 'movie', 'movies', 'Kong', ['900'], '293167');
        $this->seed('12', 'movie', 'movies', 'Solaris', [], '593');
        // The same number as Solaris: TMDB counts movies and shows separately.
        $this->seed('20', 'show', 'tv-shows', 'Severance', ['20'], '593');
        $this->seed('21', 'season', 'tv-seasons', 'Season_1', ['20'], '593');
        $this->seed('900', 'collection', 'collections', 'MonsterVerse', ['900']);
        $this->seed('901', 'collection', 'collections', 'TV_Collection', ['901']);
        $this->writePng($this->postersDir . '/movies/Unlinked.png');
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->postersDir);
        $this->removeDir($this->dataDir);
    }

    /**
     * @param list<string> $sets
     */
    private function seed(string $key, string $type, string $category, string $title, array $sets = [], ?string $tmdbId = null): void
    {
        $this->writePng($this->postersDir . '/' . $category . '/' . $title . '.png');
        (new PlexItemRepository(new Database($this->dataDir . '/marquee.sqlite')))->upsert(
            new PlexItemRecord($key, $type, $category, 'Library', $title, $title . '.png', 1, tmdbId: $tmdbId, setKeys: $sets),
        );
    }

    /**
     * @return App<\Psr\Container\ContainerInterface|null>
     */
    private function app(?FakePlexClient $plex = null): App
    {
        $plex ??= new FakePlexClient();

        return $this->makeSignedInApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            [PlexClient::class => static fn (): PlexClient => $plex],
        );
    }

    /**
     * An app nobody has signed in to, as the wall's display is.
     *
     * @return App<\Psr\Container\ContainerInterface|null>
     */
    private function display(?FakePlexClient $plex = null): App
    {
        $plex ??= new FakePlexClient();

        return $this->makeConnectedApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            [PlexClient::class => static fn (): PlexClient => $plex],
        );
    }

    /**
     * @param App<\Psr\Container\ContainerInterface|null> $app
     */
    private function press(App $app, string $category, string $filename, string $state): ResponseInterface
    {
        return $this->postForm($app, '/library/' . $category . '/wall', ['filename' => $filename, 'state' => $state]);
    }

    /**
     * @return list<string> the rating keys stored, as the next request reads them
     */
    private function hidden(): array
    {
        return array_map(
            static fn (HiddenTitle $title): string => $title->ratingKey,
            (new HiddenTitleStore($this->dataDir, new NullLogger()))->titles()->all(),
        );
    }

    /**
     * Make every write fail, by putting a directory where the lock file goes.
     */
    private function breakTheStore(): void
    {
        @unlink($this->dataDir . '/wall-hidden.lock');
        mkdir($this->dataDir . '/wall-hidden.lock');
    }

    /**
     * @param App<\Psr\Container\ContainerInterface|null> $app
     */
    private function body(App $app, string $path): string
    {
        return (string) $this->get($app, $path)->getBody();
    }

    /**
     * The labels of the wall action on each card, by poster filename.
     *
     * @return array<string, string>
     */
    private function offered(string $body): array
    {
        preg_match_all(
            '#<form class="js-mutate"[^>]*action="/library/[a-z-]+/wall".*?name="filename" value="([^"]+)".*?name="state" value="(\w+)".*?card__action-label">([^<]+)<#s',
            $body,
            $matches,
            PREG_SET_ORDER,
        );

        $offered = [];
        foreach ($matches as $match) {
            $offered[$match[1]] = $match[2] . ': ' . $match[3];
        }
        ksort($offered);

        return $offered;
    }

    // ---- The request ----

    public function testHidingAndShowingAMovie(): void
    {
        $app = $this->app();

        $response = $this->press($app, 'movies', 'Solaris.png', 'hide');
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/library/movies', $response->getHeaderLine('Location'));
        self::assertSame(['12'], $this->hidden());

        $body = $this->body($app, '/library/movies');
        self::assertStringContainsString('alert--success', $body);
        self::assertStringContainsString('Hidden from the wall.', $body);
        self::assertSame('show: Show on wall', $this->offered($body)['Solaris.png']);

        $this->press($app, 'movies', 'Solaris.png', 'show');
        self::assertSame([], $this->hidden());
        $body = $this->body($app, '/library/movies');
        self::assertStringContainsString('Shown on the wall.', $body);
        self::assertSame('hide: Hide from wall', $this->offered($body)['Solaris.png']);
    }

    /** A page that still says Hide for something already hidden. */
    public function testPressingHideTwiceKeepsItHidden(): void
    {
        $app = $this->app();
        $this->press($app, 'tv-shows', 'Severance.png', 'hide');
        $this->press($app, 'tv-shows', 'Severance.png', 'hide');

        self::assertSame(['20'], $this->hidden());
    }

    public function testACollectionHidesEachOfItsMovies(): void
    {
        $app = $this->app();
        $this->press($app, 'collections', 'MonsterVerse.png', 'hide');

        self::assertSame(['10', '11'], $this->hidden());
        $body = $this->body($app, '/library/collections');
        self::assertStringContainsString('2 movies in this collection are now hidden from the wall.', $body);
        self::assertSame(['MonsterVerse.png' => 'show: Show all on wall'], $this->offered($body));

        // One put back by itself, and the collection offers to hide all again.
        $this->press($app, 'movies', 'Kong.png', 'show');
        self::assertSame(['10'], $this->hidden());
        self::assertSame(
            ['MonsterVerse.png' => 'hide: Hide all from wall'],
            $this->offered($this->body($app, '/library/collections')),
        );

        $this->press($app, 'collections', 'MonsterVerse.png', 'show');
        self::assertSame([], $this->hidden());
    }

    public function testAMovieThatJoinsTheCollectionLaterIsNotHidden(): void
    {
        $this->press($this->app(), 'collections', 'MonsterVerse.png', 'hide');
        $this->seed('13', 'movie', 'movies', 'Skull_Island', ['900']);

        $offered = $this->offered($this->body($this->app(), '/library/all'));

        self::assertSame('hide: Hide from wall', $offered['Skull_Island.png']);
        self::assertSame('hide: Hide all from wall', $offered['MonsterVerse.png']);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function refused(): array
    {
        return [
            'a season' => ['tv-seasons', 'Season_1.png', 'hide'],
            'an unlinked poster' => ['movies', 'Unlinked.png', 'hide'],
            'a collection with no recorded movies' => ['collections', 'TV_Collection.png', 'hide'],
            'a poster that does not exist' => ['movies', 'Nothing.png', 'hide'],
            'no wanted state' => ['movies', 'Solaris.png', 'toggle'],
        ];
    }

    #[DataProvider('refused')]
    public function testRefusals(string $category, string $filename, string $state): void
    {
        $app = $this->app();
        $this->press($app, $category, $filename, $state);

        self::assertSame([], $this->hidden());
        self::assertStringContainsString('alert--error', $this->body($app, '/library/' . $category));
    }

    public function testAnUnknownCategoryIsNotFound(): void
    {
        self::assertSame(404, $this->press($this->app(), 'books', 'Solaris.png', 'hide')->getStatusCode());
    }

    public function testNothingChangesWithoutASession(): void
    {
        $response = $this->press($this->display(), 'movies', 'Solaris.png', 'hide');

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine('Location'));
        self::assertSame([], $this->hidden());
    }

    public function testNothingChangesWithoutACsrfToken(): void
    {
        $response = $this->postFormWithoutToken(
            $this->app(),
            '/library/movies/wall',
            ['filename' => 'Solaris.png', 'state' => 'hide'],
        );

        self::assertSame(403, $response->getStatusCode());
        self::assertSame([], $this->hidden());
    }

    public function testAFailedWriteIsReported(): void
    {
        $app = $this->app();
        $this->breakTheStore();
        $this->press($app, 'movies', 'Solaris.png', 'hide');

        $body = $this->body($app, '/library/movies');
        self::assertStringContainsString('alert--error', $body);
        self::assertStringContainsString('nothing was hidden from the wall', $body);
        self::assertSame('hide: Hide from wall', $this->offered($body)['Solaris.png']);
    }

    /**
     * The gallery's script reads this request's own outcome, and leaves no flash
     * behind for whatever page is loaded next.
     */
    public function testTheScriptGetsItsOwnOutcome(): void
    {
        $app = $this->app();
        $ask = function (string $filename) use ($app): mixed {
            $request = (new ServerRequestFactory())->createServerRequest('POST', '/library/movies/wall')
                ->withHeader('Accept', 'application/json')
                ->withParsedBody([
                    'filename' => $filename,
                    'state' => 'hide',
                    CsrfMiddleware::FIELD => $this->csrfToken($app),
                ]);

            return json_decode((string) $app->handle($request)->getBody(), true);
        };

        self::assertSame(['status' => 'changed', 'message' => 'Hidden from the wall.'], $ask('Solaris.png'));
        $refused = $ask('Unlinked.png');
        self::assertIsArray($refused);
        self::assertSame('failed', $refused['status']);
        self::assertStringNotContainsString('class="alert alert--', $this->body($app, '/library/movies'));
    }

    // ---- What the gallery offers ----

    public function testWhatEachPosterOffers(): void
    {
        $this->press($this->app(), 'movies', 'Godzilla.png', 'hide');

        self::assertSame(
            [
                'Godzilla.png' => 'show: Show on wall',
                'Kong.png' => 'hide: Hide from wall',
                'MonsterVerse.png' => 'hide: Hide all from wall',
                'Severance.png' => 'hide: Hide from wall',
                'Solaris.png' => 'hide: Hide from wall',
            ],
            $this->offered($this->body($this->app(), '/library/all')),
            'not a season, an unlinked poster, or a collection with no movies recorded',
        );
    }

    public function testTheTwoStatesHaveDifferentIconsAndNeitherIsFullScreen(): void
    {
        $this->press($this->app(), 'movies', 'Solaris.png', 'hide');
        $body = $this->body($this->app(), '/library/movies');

        $glyph = static function (string $label) use ($body): string {
            preg_match_all('#<svg[^>]*>((?:(?!</svg>).)*)</svg>\s*</span>\s*<span class="card__action-label">' . $label . '<#s', $body, $m);
            self::assertNotEmpty($m[1], $label);

            return $m[1][0];
        };

        self::assertCount(3, array_unique([$glyph('Hide from wall'), $glyph('Show on wall'), $glyph('Full screen')]));
    }

    public function testTheActionIsOfferedWhilePlexIsUnavailable(): void
    {
        $app = $this->app(new FakePlexClient(configured: false, failLibraries: true));

        self::assertArrayHasKey('Solaris.png', $this->offered($this->body($app, '/library/movies')));
        $this->press($app, 'movies', 'Solaris.png', 'hide');
        self::assertSame(['12'], $this->hidden());
    }

    // ---- The wall ----

    /**
     * @param App<\Psr\Container\ContainerInterface|null> $app
     *
     * @return list<string>
     */
    private function batch(App $app): array
    {
        $decoded = json_decode($this->body($app, '/wall/posters'), true);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['posters']);

        $paths = [];
        foreach ($decoded['posters'] as $url) {
            self::assertIsString($url);
            $paths[] = (string) parse_url($url, PHP_URL_PATH);
        }
        sort($paths);

        return $paths;
    }

    public function testTheWallNeitherListsNorServesAHiddenTitle(): void
    {
        $app = $this->app();
        $this->press($app, 'movies', 'Solaris.png', 'hide');
        $display = $this->display();

        $batch = $this->batch($display);
        self::assertSame(
            [
                '/wall/poster/movies/Godzilla.png',
                '/wall/poster/movies/Kong.png',
                '/wall/poster/movies/Unlinked.png',
                '/wall/poster/tv-shows/Severance.png',
            ],
            $batch,
            'an unlinked poster and a show with the same TMDB number stay',
        );
        foreach ($batch as $path) {
            self::assertSame(200, $this->get($display, $path)->getStatusCode(), $path);
        }

        self::assertSame(404, $this->get($display, '/wall/poster/movies/Solaris.png')->getStatusCode());
        self::assertSame(200, $this->get($app, '/posters/movies/Solaris.png')->getStatusCode());

        $this->press($app, 'movies', 'Solaris.png', 'show');
        self::assertContains('/wall/poster/movies/Solaris.png', $this->batch($this->display()));
    }

    public function testNowPlayingLeavesOutAHiddenTitle(): void
    {
        $this->press($this->app(), 'tv-shows', 'Severance.png', 'hide');
        $body = $this->body($this->display(new FakePlexClient(sessions: [
            new PlexSession(PlexSessionType::Episode, 'Good News', 'kim', false, '/t/20', 'Severance', 1, 1, ratingKey: '20'),
            new PlexSession(PlexSessionType::Movie, 'Kong', 'jereme', false, '/t/11', ratingKey: '11'),
        ])), '/wall/streams');

        self::assertStringNotContainsString('Severance', $body);
        self::assertStringContainsString('"title":"Kong"', $body);
    }

    /**
     * Shown when nothing is imported and when all of it is hidden, so it must be
     * true of both.
     */
    public function testTheEmptyMessageDoesNotClaimNothingWasImported(): void
    {
        $app = $this->app();
        foreach (['movies/Godzilla', 'movies/Kong', 'movies/Solaris', 'tv-shows/Severance'] as $poster) {
            [$category, $title] = explode('/', $poster);
            $this->press($app, $category, $title . '.png', 'hide');
        }
        unlink($this->postersDir . '/movies/Unlinked.png');

        self::assertSame([], $this->batch($this->display()));
        $wall = $this->body($this->display(), '/wall');
        self::assertStringNotContainsString('Import some', $wall);
        self::assertStringContainsString('may be hidden from the wall', $wall);
    }

    public function testADamagedListBreaksNeitherTheWallNorTheGallery(): void
    {
        file_put_contents($this->dataDir . '/wall-hidden.json', '{');

        self::assertCount(5, $this->batch($this->display()));
        self::assertSame(200, $this->get($this->app(), '/library/all')->getStatusCode());
    }

    // ---- Importing ----

    public function testImportingIsUnaffectedAndTheTitleStaysHidden(): void
    {
        $library = new PlexLibrary('1', 'Movies', 'movie');
        $import = function (PlexItem $movie) use ($library): FakePlexClient {
            $plex = new FakePlexClient([$library], ['1' => [$movie]]);
            $this->postForm($this->app($plex), '/plex/import', ['sections' => ['1'], 'types' => ['movie']]);

            return $plex;
        };

        $import(new PlexItem('50', PlexMediaType::Movie, 'Stalker', 1979, '/t/50', 'Movies', sectionKey: '1', tmdbId: '1398'));
        $repo = fn (): PlexItemRepository => new PlexItemRepository(new Database($this->dataDir . '/marquee.sqlite'));
        $first = $repo()->findByRatingKey('50');
        self::assertNotNull($first);
        $this->press($this->app(), 'movies', $first->filename, 'hide');
        self::assertSame(['50'], $this->hidden());

        // Renamed in Plex, with new artwork.
        $plex = $import(new PlexItem('50', PlexMediaType::Movie, 'The Zone', 1979, '/t/50b', 'Movies', sectionKey: '1', tmdbId: '1398'));
        self::assertSame(['50'], $plex->downloads, 'a hidden title is downloaded like any other');
        $renamed = $repo()->findByRatingKey('50');
        self::assertNotNull($renamed);
        self::assertSame('The Zone', $renamed->title);
        $this->assertHiddenOnTheWall($renamed->filename);

        // The database deleted, and the title re-added under a new rating key.
        foreach (glob($this->dataDir . '/marquee.sqlite*') ?: [] as $file) {
            unlink($file);
        }
        $plex = $import(new PlexItem('77', PlexMediaType::Movie, 'The Zone', 1979, '/t/77', 'Movies', sectionKey: '1', tmdbId: '1398'));
        self::assertSame(['77'], $plex->downloads);
        $readded = $repo()->findByRatingKey('77');
        self::assertNotNull($readded);
        $this->assertHiddenOnTheWall($readded->filename);
    }

    private function assertHiddenOnTheWall(string $filename): void
    {
        self::assertFileExists($this->postersDir . '/movies/' . $filename);
        self::assertNotContains('/wall/poster/movies/' . $filename, $this->batch($this->display()));
        self::assertSame('show: Show on wall', $this->offered($this->body($this->app(), '/library/movies'))[$filename]);
    }

    // ---- Settings ----

    /**
     * @param array<string, string|list<string>> $fields
     *
     * @return array<string, string|list<string>>
     */
    private function settings(array $fields = []): array
    {
        return array_merge([
            'site_title' => 'Marquee',
            'images_per_page' => '24',
            'default_sort' => 'alphabetical',
            'max_file_size' => '5',
            'plex_connect_timeout' => '10',
            'plex_request_timeout' => '60',
            'session_duration' => '30',
            'auto_import_interval' => '24h',
        ], $fields);
    }

    public function testSettingsSaysWhenNothingIsHidden(): void
    {
        $body = $this->body($this->app(), '/settings');

        self::assertStringContainsString('Nothing is hidden from the Poster Wall.', $body);
        self::assertStringContainsString('<strong>Hide from wall</strong>', $body);
        self::assertStringContainsString('<strong>Hide all from wall</strong>', $body);
        self::assertStringNotContainsString('wall_show[]', $body);
    }

    public function testSettingsListsHiddenTitlesEvenWithoutAPoster(): void
    {
        $app = $this->app();
        $this->press($app, 'movies', 'Solaris.png', 'hide');
        $this->press($app, 'tv-shows', 'Severance.png', 'hide');
        (new PlexItemRepository(new Database($this->dataDir . '/marquee.sqlite')))->deleteByRatingKey('12');
        unlink($this->postersDir . '/movies/Solaris.png');

        preg_match_all('#checkbox__label">([^<]+ · [^<]+)<#', $this->body($app, '/settings'), $m);
        self::assertSame(['Severance · TV show', 'Solaris · Movie'], $m[1]);

        $this->postForm($app, '/settings', $this->settings(['wall_show' => ['12']]));
        self::assertSame(['20'], $this->hidden());
        self::assertStringContainsString('Settings saved.', $this->body($app, '/settings'));
    }

    /** Also what a page left open since before something was hidden submits. */
    public function testSavingSomethingElseKeepsEverythingHidden(): void
    {
        $app = $this->app();
        $this->press($app, 'movies', 'Solaris.png', 'hide');
        $this->postForm($app, '/settings', $this->settings(['site_title' => 'Lobby']));

        self::assertSame(['12'], $this->hidden());
    }

    public function testARefusedSubmissionShowsNothingAgainAndKeepsTheSelection(): void
    {
        $app = $this->app();
        $this->press($app, 'movies', 'Solaris.png', 'hide');
        $this->press($app, 'tv-shows', 'Severance.png', 'hide');

        $body = (string) $this->postForm(
            $app,
            '/settings',
            $this->settings(['site_title' => '', 'wall_show' => ['12']]),
        )->getBody();

        self::assertSame(['12', '20'], $this->hidden());
        self::assertMatchesRegularExpression('/value="12" checked/', $body);
        self::assertDoesNotMatchRegularExpression('/value="20" checked/', $body);
    }

    public function testSelectAllIsOfferedForMoreThanOneTitle(): void
    {
        $app = $this->app();
        $label = function (string $body): ?string {
            return preg_match('#<button type="button"[^>]*data-select-all>([^<]+)</button>#', $body, $m) === 1 ? $m[1] : null;
        };

        $this->press($app, 'movies', 'Solaris.png', 'hide');
        self::assertNull($label($this->body($app, '/settings')));

        $this->press($app, 'tv-shows', 'Severance.png', 'hide');
        self::assertSame('Select all', $label($this->body($app, '/settings')));

        $refused = fn (string ...$keys): string => (string) $this->postForm(
            $app,
            '/settings',
            $this->settings(['site_title' => '', 'wall_show' => array_values($keys)]),
        )->getBody();
        self::assertSame('Select all', $label($refused('12')));
        self::assertSame('Unselect all', $label($refused('12', '20')));

        $this->postForm($app, '/settings', $this->settings(['wall_show' => ['12', '20']]));
        self::assertSame([], $this->hidden());
    }

    /** Twelve is the most that is shown without opening anything. */
    public function testALongListStartsClosedUnlessItHoldsASelection(): void
    {
        $app = $this->app();
        $hide = function (int $from, int $to): void {
            (new HiddenTitleStore($this->dataDir, new NullLogger()))->add(array_map(
                static fn (int $n): HiddenTitle => new HiddenTitle((string) $n, PlexMediaType::Movie, null, 'Movie ' . $n),
                range($from, $to),
            ));
        };

        $hide(101, 112);
        $body = $this->body($this->app(), '/settings');
        self::assertStringNotContainsString('<details', $body);
        self::assertSame(12, substr_count($body, 'name="wall_show[]"'));

        $hide(113, 113);
        $app = $this->app();
        $body = $this->body($app, '/settings');
        self::assertStringContainsString('<details class="disclosure">', $body);
        self::assertStringContainsString('13 hidden titles</summary>', $body);
        self::assertSame(13, substr_count($body, 'name="wall_show[]"'));

        $refused = (string) $this->postForm(
            $app,
            '/settings',
            $this->settings(['site_title' => '', 'wall_show' => ['105']]),
        )->getBody();
        self::assertStringContainsString('<details class="disclosure" open>', $refused);
    }

    public function testSettingsReportsAFailedWrite(): void
    {
        $app = $this->app();
        $this->press($app, 'movies', 'Solaris.png', 'hide');
        $this->breakTheStore();
        $this->postForm($app, '/settings', $this->settings(['wall_show' => ['12']]));

        self::assertStringContainsString('They are still hidden.', $this->body($app, '/settings'));
        self::assertSame(['12'], $this->hidden());
    }
}
