<?php

declare(strict_types=1);

namespace App\Tests\Unit\Poster;

use App\Config\LibraryExclusions;
use App\Database\Database;
use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexMediaType;
use App\Poster\FilesystemPosterStorage;
use App\Poster\Source\MatchingSet;
use App\Poster\Source\MatchingSetReview;
use App\Poster\Source\MatchingSetRow;
use App\Poster\Source\PosterCandidate;
use App\Poster\Source\PosterSet;
use App\Poster\Source\PosterSetItem;
use App\Tests\Support\MakesImages;
use PHPUnit\Framework\TestCase;

final class MatchingSetTest extends TestCase
{
    use MakesImages;

    private string $dir;
    private PlexItemRepository $items;

    protected function setUp(): void
    {
        $this->dir = $this->makeTempDir();
        $this->items = new PlexItemRepository(new Database(':memory:'));
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->dir);
    }

    /**
     * Record an item, and put its poster on disk unless told not to.
     *
     * @param list<string> $sets
     */
    private function have(
        PlexMediaType $type,
        string $key,
        string $title,
        ?string $tmdbId = null,
        ?int $season = null,
        array $sets = [],
        string $library = 'Library',
        bool $file = true,
    ): PlexItemRecord {
        $category = $type->category()->value;
        $record = new PlexItemRecord($key, $type->value, $category, $library, $title, $key . '.jpg', 1, seasonNumber: $season, tmdbId: $tmdbId, setKeys: $sets);
        $this->items->upsert($record);
        if ($file) {
            @mkdir($this->dir . '/' . $category);
            file_put_contents($this->dir . '/' . $category . '/' . $key . '.jpg', 'x');
        }

        return $record;
    }

    /**
     * A set entry whose poster address is its label, so a test can say which
     * poster an item was given.
     */
    private function entry(PlexMediaType $type, string $label, ?string $tmdbId = null, ?int $season = null, string $title = ''): PosterSetItem
    {
        return new PosterSetItem($type, $title, new PosterCandidate($label, creator: 'Ikonok'), $tmdbId, $season);
    }

    /**
     * @param list<string> $excluded
     */
    private function review(PlexItemRecord $start, string $previewed, array $excluded = [], PosterSetItem ...$entries): MatchingSetReview
    {
        return (new MatchingSet(
            $this->items,
            new FilesystemPosterStorage($this->dir, ['jpg']),
            new LibraryExclusions($excluded),
        ))->review(new PosterSet('Ikonok', array_values($entries)), $start, $previewed);
    }

    /**
     * @return array<array-key, string> rating key => poster it would be given
     */
    private function given(MatchingSetReview $review): array
    {
        return array_map(
            static fn (MatchingSetRow $r): string => $r->poster->url,
            array_column(array_map(static fn (MatchingSetRow $r): array => [$r->item->ratingKey, $r], $review->rows), 1, 0),
        );
    }

    /**
     * @return list<string>
     */
    private function selected(MatchingSetReview $review): array
    {
        $keys = [];
        foreach ($review->rows as $row) {
            if ($row->selected) {
                $keys[] = $row->item->ratingKey;
            }
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    private function notCovered(MatchingSetReview $review): array
    {
        return array_map(static fn (PlexItemRecord $r): string => $r->ratingKey, $review->notCovered);
    }

    public function testAShowAndItsSeasonsAreMatchedAndTheRestIsListed(): void
    {
        $this->have(PlexMediaType::Show, 'show', 'Breaking Bad', '1396', sets: ['show']);
        $this->have(PlexMediaType::Season, 's0', 'Specials', '1396', 0, ['show']);
        $start = $this->have(PlexMediaType::Season, 's1', 'Season 1', '1396', 1, ['show']);
        $this->have(PlexMediaType::Season, 's6', 'Season 6', '1396', 6, ['show']);
        $this->have(PlexMediaType::Show, 'other', 'Breaking Bad', '999', sets: ['other']);

        $review = $this->review(
            $start,
            'one',
            [],
            $this->entry(PlexMediaType::Show, 'cover', '1396'),
            $this->entry(PlexMediaType::Season, 'specials', '1396', 0),
            $this->entry(PlexMediaType::Season, 'one', '1396', 1),
            $this->entry(PlexMediaType::Season, 'two', '1396', 2),
        );

        self::assertSame(['show' => 'cover', 's0' => 'specials', 's1' => 'one'], $this->given($review));
        self::assertSame(['show', 's0', 's1'], $this->selected($review));
        self::assertSame(['s6'], $this->notCovered($review));
        self::assertFalse($review->coversOnlyTheStart());
        self::assertFalse($review->spansLibraries());
    }

    public function testEveryCopyOfAFilmIsOfferedAndSelected(): void
    {
        $start = $this->have(PlexMediaType::Movie, 'hd', 'The Matrix', '603', library: 'HD');
        $this->have(PlexMediaType::Movie, 'uhd', 'The Matrix', '603', library: '4K');

        $review = $this->review($start, 'matrix', [], $this->entry(PlexMediaType::Movie, 'matrix', '603'));

        self::assertEqualsCanonicalizing(['hd', 'uhd'], $this->selected($review));
        self::assertTrue($review->spansLibraries());
        self::assertFalse($review->coversOnlyTheStart());
    }

    /**
     * Two posters for one film: each copy is changed once, and to the one the
     * user was looking at.
     */
    public function testAnItemIsGivenOnePosterOnly(): void
    {
        $start = $this->have(PlexMediaType::Movie, 'hd', 'The Matrix', '603', library: 'HD');
        $this->have(PlexMediaType::Movie, 'uhd', 'The Matrix', '603', library: '4K');

        $review = $this->review(
            $start,
            'second',
            [],
            $this->entry(PlexMediaType::Movie, 'first', '603'),
            $this->entry(PlexMediaType::Movie, 'second', '603'),
        );

        self::assertEqualsCanonicalizing(['hd' => 'second', 'uhd' => 'second'], $this->given($review));
        self::assertCount(2, $review->rows);
    }

    public function testATitleNeverMatches(): void
    {
        $start = $this->have(PlexMediaType::Movie, '1', 'The Matrix', '603');
        $this->have(PlexMediaType::Movie, '2', 'The Matrix Reloaded');

        $review = $this->review(
            $start,
            'one',
            [],
            $this->entry(PlexMediaType::Movie, 'one', '603', title: 'The Matrix'),
            $this->entry(PlexMediaType::Movie, 'two', '604', title: 'The Matrix Reloaded'),
        );

        self::assertSame([1 => 'one'], $this->given($review));
        self::assertTrue($review->coversOnlyTheStart());
    }

    public function testTheStartingItemNeedsNoIdentifier(): void
    {
        $start = $this->have(PlexMediaType::Movie, 'start', 'The Matrix');

        $review = $this->review(
            $start,
            'previewed',
            [],
            $this->entry(PlexMediaType::Movie, 'another', '604'),
            $this->entry(PlexMediaType::Movie, 'previewed', '603'),
        );

        self::assertSame(['start' => 'previewed'], $this->given($review));
    }

    public function testTheStartingItemFallsBackToItsIdentifierWhenThePosterIsGone(): void
    {
        $start = $this->have(PlexMediaType::Movie, 'start', 'The Matrix', '603');

        $review = $this->review($start, 'gone', [], $this->entry(PlexMediaType::Movie, 'now', '603'));

        self::assertSame(['start' => 'now'], $this->given($review));
    }

    public function testExcludedLibrariesAndMissingFilesAreLeftOut(): void
    {
        $start = $this->have(PlexMediaType::Season, 's1', 'Season 1', '1396', 1, ['show']);
        $this->have(PlexMediaType::Season, 's2', 'Season 2', '1396', 2, ['show'], library: 'Hidden');
        $this->have(PlexMediaType::Season, 's3', 'Season 3', '1396', 3, ['show'], file: false);
        $this->have(PlexMediaType::Season, 's8', 'Season 8', '1396', 8, ['show'], library: 'Hidden');
        $this->have(PlexMediaType::Season, 's9', 'Season 9', '1396', 9, ['show'], file: false);

        $review = $this->review(
            $start,
            'one',
            ['hidden'],
            $this->entry(PlexMediaType::Season, 'one', '1396', 1),
            $this->entry(PlexMediaType::Season, 'two', '1396', 2),
            $this->entry(PlexMediaType::Season, 'three', '1396', 3),
        );

        self::assertSame(['s1' => 'one'], $this->given($review));
        self::assertSame([], $this->notCovered($review));
    }

    public function testACollectionIsSelectedOnlyWhenItsNameAgrees(): void
    {
        $this->have(PlexMediaType::Collection, 'named', 'the matrix!', sets: ['named']);
        $this->have(PlexMediaType::Collection, 'renamed', "Neo's Films", sets: ['renamed']);
        $start = $this->have(PlexMediaType::Movie, 'film', 'The Matrix', '603', sets: ['named', 'renamed']);
        $this->have(PlexMediaType::Movie, 'second', 'The Matrix Reloaded', '604', sets: ['renamed'], file: false);
        $this->have(PlexMediaType::Movie, 'extra', 'The Animatrix', '55931', sets: ['named']);
        $this->have(PlexMediaType::Movie, 'unrelated', 'Alien', '348', sets: ['renamed']);
        $this->have(PlexMediaType::Movie, 'unknown', 'A Fan Edit', sets: ['named']);

        $review = $this->review(
            $start,
            'film',
            [],
            $this->entry(PlexMediaType::Collection, 'cover', title: 'The Matrix Collection'),
            $this->entry(PlexMediaType::Movie, 'film', '603'),
            $this->entry(PlexMediaType::Movie, 'second', '604'),
        );

        self::assertEqualsCanonicalizing(['named', 'renamed', 'film'], array_keys($this->given($review)));
        self::assertEqualsCanonicalizing(['named', 'film'], $this->selected($review));
        // Not "Alien": its collection is not known to be the set's. Not the fan edit either: with no
        // identifier, saying the set lacks it would be a guess.
        self::assertSame(['extra'], $this->notCovered($review));
    }

    /**
     * A library with one collection and its films, reviewed from the first film
     * against a set for "Austin Powers Collection" holding films 1, 2 and 3.
     *
     * @param list<?string> $filmIds the TMDB id of each film in the collection
     */
    private function reviewCollection(string $name, array $filmIds): MatchingSetReview
    {
        $this->have(PlexMediaType::Collection, 'collection', $name, sets: ['collection']);
        $films = [];
        foreach ($filmIds as $index => $id) {
            $films[] = $this->have(PlexMediaType::Movie, 'film' . $index, 'Film ' . $index, $id, sets: ['collection']);
        }

        return $this->review(
            $films[0],
            'one',
            [],
            $this->entry(PlexMediaType::Collection, 'cover', title: 'Austin Powers Collection'),
            $this->entry(PlexMediaType::Movie, 'one', '1'),
            $this->entry(PlexMediaType::Movie, 'two', '2'),
            $this->entry(PlexMediaType::Movie, 'three', '3'),
        );
    }

    public function testAMixSharingAFewFilmsIsLeftOutWithoutMention(): void
    {
        $review = $this->reviewCollection('Will Ferrell', ['1', '2', '10', '11', '12']);

        self::assertSame(['film0' => 'one', 'film1' => 'two'], $this->given($review));
        self::assertSame([], $this->notCovered($review));
    }

    public function testARenamedCollectionIsOfferedButNotSelected(): void
    {
        $review = $this->reviewCollection('Austin Powers Trilogy', ['1', '2', '3']);

        self::assertSame('cover', $this->given($review)['collection'] ?? null);
        self::assertSame(['film0', 'film1', 'film2'], $this->selected($review));
    }

    public function testACollectionWithExactlyHalfItsFilmsMatchedIsLeftOut(): void
    {
        $review = $this->reviewCollection('Comedy Night', ['1', '10']);

        self::assertSame(['film0' => 'one'], $this->given($review));
    }

    public function testACollectionOfTheSameNameIsSelectedHoweverFewFilmsMatch(): void
    {
        $review = $this->reviewCollection('Austin Powers', ['1', '10', '11', '12']);

        self::assertSame(['collection', 'film0'], $this->selected($review));
    }

    /**
     * The only identified film is matched, so leaving the other out of the count
     * would make this the whole collection rather than half of it.
     */
    public function testAFilmWithNoIdentifierCountsTowardTheTotal(): void
    {
        $review = $this->reviewCollection('Comedy Night', ['1', null]);

        self::assertSame(['film0' => 'one'], $this->given($review));
    }

    public function testAStartingCollectionIsKeptWhenThePreviewedPosterIsGone(): void
    {
        $start = $this->have(PlexMediaType::Collection, 'mix', 'Will Ferrell', sets: ['mix']);
        $this->have(PlexMediaType::Movie, 'film', 'Austin Powers', '1', sets: ['mix']);
        $this->have(PlexMediaType::Movie, 'elf', 'Elf', '10', sets: ['mix']);
        $this->have(PlexMediaType::Movie, 'anchorman', 'Anchorman', '11', sets: ['mix']);

        $review = $this->review(
            $start,
            'gone',
            [],
            $this->entry(PlexMediaType::Collection, 'cover', title: 'Austin Powers Collection'),
            $this->entry(PlexMediaType::Movie, 'one', '1'),
        );

        self::assertSame(['mix' => 'cover', 'film' => 'one'], $this->given($review));
        self::assertSame(['mix', 'film'], $this->selected($review));
    }

    public function testACollectionTheUserStartedFromIsAlwaysSelected(): void
    {
        $start = $this->have(PlexMediaType::Collection, 'mix', 'Sci-Fi Favorites', sets: ['mix']);

        $review = $this->review(
            $start,
            'cover',
            [],
            $this->entry(PlexMediaType::Collection, 'cover', title: 'The Matrix Collection'),
        );

        self::assertSame(['mix'], $this->selected($review));
    }

    public function testASetForNothingInTheLibraryIsEmpty(): void
    {
        $start = $this->have(PlexMediaType::Movie, 'start', 'Alien', '348');

        $review = $this->review($start, 'gone', [], $this->entry(PlexMediaType::Movie, 'matrix', '603'));

        self::assertSame([], $review->rows);
        self::assertFalse($review->coversOnlyTheStart());
    }
}
