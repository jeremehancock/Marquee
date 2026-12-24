<?php

declare(strict_types=1);

namespace App\Poster\Wall;

use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexMediaType;
use App\Poster\Poster;
use App\Poster\PosterCategory;
use App\Poster\PosterFacts;
use App\Poster\PosterFactsIndex;

/**
 * The one place that answers "is this hidden from the wall?".
 *
 * The slideshow, Now Playing, the wall's public image address, the gallery's
 * button and the Settings list all ask here, so they cannot disagree. Importing
 * never does: hiding affects the wall and nothing else.
 *
 * Nothing here reads the database while nothing is hidden, which is most
 * installs, so the wall costs them exactly what it did before.
 */
final class WallVisibility
{
    public function __construct(
        private readonly HiddenTitleStore $store,
        private readonly PlexItemRepository $items,
    ) {
    }

    public function isHidden(PlexMediaType $type, string $ratingKey, ?string $tmdbId): bool
    {
        return $this->store->titles()->contains($type, $ratingKey, $tmdbId);
    }

    /**
     * The same question about something known only by its rating key, as a
     * playing item is. The TMDB id comes from our own record of it, so an item
     * never imported is recognised by its rating key alone.
     */
    public function isPlexItemHidden(PlexMediaType $type, string $ratingKey): bool
    {
        if ($this->store->titles()->isEmpty()) {
            return false;
        }

        return $this->isHidden($type, $ratingKey, $this->items->findByRatingKey($ratingKey)?->tmdbId);
    }

    public function isPosterHidden(PosterCategory $category, string $filename): bool
    {
        $type = self::typeFor($category);
        if ($type === null || $this->store->titles()->isEmpty()) {
            return false;
        }

        $record = $this->items->findByFilename($category->value, $filename);

        return $record !== null && $this->isHidden($type, $record->ratingKey, $record->tmdbId);
    }

    /**
     * One category's posters with the hidden ones left out. A poster with no
     * Plex record cannot be hidden, so it stays.
     *
     * @param list<Poster> $posters
     *
     * @return list<Poster>
     */
    public function visible(PosterCategory $category, array $posters): array
    {
        $type = self::typeFor($category);
        if ($type === null || $posters === [] || $this->store->titles()->isEmpty()) {
            return $posters;
        }

        $facts = $this->items->factsForCategory($category->value);

        return array_values(array_filter(
            $posters,
            function (Poster $poster) use ($facts, $type): bool {
                $fact = $facts[$poster->filename] ?? PosterFacts::none();

                return !$fact->mapped || !$this->isHidden($type, $fact->ratingKey, $fact->tmdbId);
            },
        ));
    }

    /**
     * What the gallery offers on each card, worked out from facts already read.
     *
     * @param array<string, PosterFacts> $movies every movie's facts, which decide
     *                                           what a collection offers
     */
    public function actions(PosterFactsIndex $facts, array $movies): WallActions
    {
        return new WallActions($this->store->titles(), $facts, $movies);
    }

    /**
     * The titles that hiding this poster would hide: itself for a movie or show,
     * every recorded movie for a collection. Empty for a poster the action does
     * not apply to, which is how a request naming one is refused.
     *
     * @return list<HiddenTitle>
     */
    public function titlesFor(PosterCategory $category, string $filename): array
    {
        $record = $this->items->findByFilename($category->value, $filename);
        if ($record === null) {
            return [];
        }

        if ($category === PosterCategory::Collections) {
            $titles = [];
            foreach ($this->items->findBySetKey($record->ratingKey) as $member) {
                if ($member->category === PosterCategory::Movies->value) {
                    $titles[] = self::titleOf($member, PosterCategory::Movies, PlexMediaType::Movie);
                }
            }

            return $titles;
        }

        $type = self::typeFor($category);

        return $type === null ? [] : [self::titleOf($record, $category, $type)];
    }

    /**
     * @param list<HiddenTitle> $titles
     *
     * @throws HiddenTitlesNotStored
     */
    public function hide(array $titles): void
    {
        $this->store->add($titles);
    }

    /**
     * @param list<HiddenTitle> $titles
     *
     * @throws HiddenTitlesNotStored
     */
    public function show(array $titles): void
    {
        $this->store->remove($titles);
    }

    /**
     * Show the listed titles again, named by the rating keys the Settings list
     * was drawn with. A key that is no longer listed has nothing left to undo.
     *
     * @param list<string> $ratingKeys
     *
     * @throws HiddenTitlesNotStored
     */
    public function showListed(array $ratingKeys): void
    {
        $titles = array_values(array_filter(
            $this->store->titles()->all(),
            static fn (HiddenTitle $title): bool => in_array($title->ratingKey, $ratingKeys, true),
        ));

        if ($titles !== []) {
            $this->show($titles);
        }
    }

    /**
     * @return list<HiddenTitle> in alphabetical order
     */
    public function hiddenTitles(): array
    {
        return $this->store->titles()->alphabetical();
    }

    /**
     * What kind of title a category's posters are, or null where they are not a
     * title the wall shows.
     */
    public static function typeFor(PosterCategory $category): ?PlexMediaType
    {
        return match ($category) {
            PosterCategory::Movies => PlexMediaType::Movie,
            PosterCategory::TvShows => PlexMediaType::Show,
            PosterCategory::TvSeasons, PosterCategory::Collections => null,
        };
    }

    private static function titleOf(PlexItemRecord $record, PosterCategory $category, PlexMediaType $type): HiddenTitle
    {
        return new HiddenTitle(
            $record->ratingKey,
            $type,
            $record->tmdbId,
            // The caption the gallery shows, so Settings names it the same way.
            (new Poster($category, $record->filename, 0, 0))->captionTitle($record->title, $record->year),
        );
    }
}
