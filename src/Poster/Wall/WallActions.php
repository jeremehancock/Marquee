<?php

declare(strict_types=1);

namespace App\Poster\Wall;

use App\Plex\PlexMediaType;
use App\Poster\Poster;
use App\Poster\PosterCategory;
use App\Poster\PosterFacts;
use App\Poster\PosterFactsIndex;

/**
 * Which wall action each poster in one render offers, if any.
 */
final class WallActions
{
    /**
     * Whether every recorded movie of a collection is hidden, by the
     * collection's rating key. A collection with no recorded movies is absent.
     *
     * @var array<array-key, bool>
     */
    private readonly array $collections;

    /**
     * @param array<string, PosterFacts> $movies
     */
    public function __construct(
        private readonly HiddenTitles $hidden,
        private readonly PosterFactsIndex $facts,
        array $movies,
    ) {
        $collections = [];
        foreach ($movies as $movie) {
            $isHidden = $this->hidden->contains(PlexMediaType::Movie, $movie->ratingKey, $movie->tmdbId);
            foreach ($movie->setKeys as $key) {
                $collections[$key] = ($collections[$key] ?? true) && $isHidden;
            }
        }

        $this->collections = $collections;
    }

    /**
     * Null where the action means nothing: a season, a poster with no Plex
     * record, or a collection with no recorded movies.
     *
     * Asks for the mapping and not for a live connection, because nothing about
     * hiding talks to Plex.
     */
    public function for(Poster $poster): ?WallAction
    {
        $facts = $this->facts->for($poster);
        if (!$facts->mapped) {
            return null;
        }

        if ($poster->category === PosterCategory::Collections) {
            $hidden = $this->collections[$facts->ratingKey] ?? null;

            return $hidden === null ? null : new WallAction(true, $hidden, $facts->ratingKey, '', []);
        }

        $type = WallVisibility::typeFor($poster->category);
        if ($type === null) {
            return null;
        }

        return new WallAction(
            false,
            $this->hidden->contains($type, $facts->ratingKey, $facts->tmdbId),
            $facts->ratingKey,
            $facts->tmdbId === null ? '' : $type->value . ':' . $facts->tmdbId,
            $facts->setKeys,
        );
    }
}
