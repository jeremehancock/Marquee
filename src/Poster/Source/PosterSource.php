<?php

declare(strict_types=1);

namespace App\Poster\Source;

/**
 * Finds candidate posters for a media item, and the sets some of them belong to.
 */
interface PosterSource
{
    public function find(PosterQuery $query): PosterSearchResult;

    /**
     * Everything in one set, named by the reference a candidate carried.
     */
    public function set(PosterSetReference $reference): PosterSetResult;
}
