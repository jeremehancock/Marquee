<?php

declare(strict_types=1);

namespace App\Poster\Source;

/**
 * What a set of posters is made for: one film, one show with its seasons, or a
 * film collection with its films.
 *
 * The values are the poster source's own, so {@see tryFrom()} is the whole parse.
 */
enum PosterSetType: string
{
    case Movie = 'movie';
    case Show = 'show';
    case Collection = 'collection';
}
