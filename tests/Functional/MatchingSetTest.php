<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Database\Database;
use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexMediaType;
use App\Poster\Source\PosterCandidate;
use App\Poster\Source\PosterSet;
use App\Poster\Source\PosterSetItem;
use App\Poster\Source\PosterSetOutcome;
use App\Poster\Source\PosterSetReference;
use App\Poster\Source\PosterSetResult;
use App\Poster\Source\PosterSetType;
use App\Poster\Source\PosterSource;
use App\Tests\AppTestCase;
use App\Tests\Support\FakePosterSource;
use App\Tests\Support\MakesImages;

final class MatchingSetTest extends AppTestCase
{
    use MakesImages;

    private const PATH = '/library/movies/matching-set?filename=hd.jpg&id=53527&type=collection&url=https%3A%2F%2Fimg%2Fa.jpg';

    private string $postersDir;
    private string $dataDir;

    protected function setUp(): void
    {
        $this->postersDir = $this->makeTempDir();
        $this->dataDir = $this->makeTempDir();
        mkdir($this->postersDir . '/movies');

        $repo = new PlexItemRepository(new Database($this->dataDir . '/marquee.sqlite'));
        foreach (['hd' => 'HD', 'uhd' => '4K'] as $key => $library) {
            file_put_contents($this->postersDir . '/movies/' . $key . '.jpg', $this->pngBytes(2, 3));
            $repo->upsert(new PlexItemRecord($key, 'movie', 'movies', $library, 'The Matrix', $key . '.jpg', 1, year: 1999, tmdbId: '603'));
        }
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->postersDir);
        $this->removeDir($this->dataDir);
    }

    private function matrix(?string $tmdbId = '603'): PosterSet
    {
        return new PosterSet('willtong93', [
            new PosterSetItem(
                PlexMediaType::Movie,
                'The Matrix',
                new PosterCandidate('https://img/a.jpg', 'https://img/a.avif', 'mediux', page: 'https://example.test/sets/1', creator: 'willtong93'),
                $tmdbId,
            ),
        ], 'https://example.test/sets/1');
    }

    /**
     * @return array<string, mixed>
     */
    private function ask(FakePosterSource $source, string $path = self::PATH): array
    {
        $app = $this->makeSignedInApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            [PosterSource::class => static fn (): PosterSource => $source],
        );
        $response = $this->get($app, $path);
        self::assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();
        self::assertStringNotContainsStringIgnoringCase('mediux', $body, 'The page never learns which service it is.');

        /** @var array<string, mixed> $payload */
        $payload = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        return $payload;
    }

    public function testDescribesEachMatchingItem(): void
    {
        $source = new FakePosterSource(setResult: PosterSetResult::found($this->matrix()));

        $payload = $this->ask($source);

        self::assertEquals(new PosterSetReference(53527, PosterSetType::Collection), $source->askedForSet);
        self::assertSame('willtong93', $payload['creator']);
        self::assertSame('https://example.test/sets/1', $payload['page']);
        self::assertNull($payload['notice']);
        self::assertNull($payload['note']);
        self::assertNull($payload['error']);
        self::assertSame([], $payload['notCovered']);

        self::assertIsArray($payload['rows']);
        self::assertSame(['HD', '4K'], array_column($payload['rows'], 'library'));
        $row = $payload['rows'][0];
        self::assertIsArray($row);
        self::assertIsString($row['current']);
        self::assertStringStartsWith('/posters/movies/hd.jpg?v=', $row['current']);
        unset($row['current']);
        self::assertSame([
            'category' => 'movies',
            'filename' => 'hd.jpg',
            'title' => 'The Matrix (1999)',
            'type' => 'Movie',
            'library' => 'HD',
            'url' => 'https://img/a.jpg',
            'thumb' => 'https://img/a.avif',
            'page' => 'https://example.test/sets/1',
            'attributionRequired' => false,
            'selected' => true,
        ], $row);
    }

    public function testSaysWhenTheSetIsIncomplete(): void
    {
        $payload = $this->ask(new FakePosterSource(setResult: PosterSetResult::found($this->matrix(null), partial: true)));

        self::assertIsArray($payload['rows']);
        self::assertCount(1, $payload['rows']);
        self::assertIsArray($payload['rows'][0]);
        self::assertNull($payload['rows'][0]['library'], 'One library needs no naming.');
        self::assertSame('Some of this set could not be read, so posters may be missing.', $payload['notice']);
        self::assertNull($payload['note'], 'A set that was not read in full may have more than one poster.');
    }

    public function testASetOfOneIsToldApartFromASetWithNothingElseForThisLibrary(): void
    {
        $one = $this->matrix(null);
        $payload = $this->ask(new FakePosterSource(setResult: PosterSetResult::found($one)));
        self::assertSame('This is the only poster in this set.', $payload['note']);
        self::assertNull($payload['notice']);

        $more = new PosterSet('willtong93', [...$one->items, new PosterSetItem(
            PlexMediaType::Movie,
            'Alien',
            new PosterCandidate('https://img/b.jpg', creator: 'willtong93'),
            '348',
        )]);
        $payload = $this->ask(new FakePosterSource(setResult: PosterSetResult::found($more)));
        self::assertSame('This set has other posters, but none for anything else in your library.', $payload['note']);
    }

    public function testEachFailureSaysSomethingDifferent(): void
    {
        $messages = [];
        foreach ([PosterSetOutcome::NotFound, PosterSetOutcome::RateLimited, PosterSetOutcome::Unavailable] as $outcome) {
            $payload = $this->ask(new FakePosterSource(setResult: PosterSetResult::failed($outcome)));
            self::assertSame([], $payload['rows']);
            self::assertIsString($payload['error']);
            $messages[] = $payload['error'];
        }

        self::assertCount(3, array_unique($messages));
    }

    public function testAnythingThatDoesNotNameASetIsRefusedWithoutAsking(): void
    {
        $source = new FakePosterSource();

        foreach (['id=0&type=show', 'id=abc&type=show', 'id=1&type=boxset', 'type=show', ''] as $query) {
            $payload = $this->ask($source, '/library/movies/matching-set?filename=hd.jpg&' . $query);
            self::assertIsString($payload['error']);
        }
        self::assertIsString($this->ask($source, '/library/movies/matching-set?filename=nope.jpg&id=1&type=show')['error']);
        self::assertNull($source->askedForSet);
    }

    public function testNeedsASignedInSession(): void
    {
        $source = new FakePosterSource(setResult: PosterSetResult::found($this->matrix()));
        $app = $this->makeConnectedApp(
            ['POSTERS_DIR' => $this->postersDir, 'DATA_DIR' => $this->dataDir],
            [PosterSource::class => static fn (): PosterSource => $source],
        );

        self::assertSame(302, $this->get($app, self::PATH)->getStatusCode());
        self::assertNull($source->askedForSet);
    }
}
