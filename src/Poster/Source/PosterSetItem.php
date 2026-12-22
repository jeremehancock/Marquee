<?php

declare(strict_types=1);

namespace App\Poster\Source;

use App\Plex\PlexMediaType;

/**
 * One work a set has a poster for.
 *
 * A season's `$tmdbId` and `$title` are its **show's**, as everywhere else in
 * this application. A collection has no usable id.
 */
final class PosterSetItem
{
    public function __construct(
        public readonly PlexMediaType $mediaType,
        public readonly string $title,
        public readonly PosterCandidate $poster,
        public readonly ?string $tmdbId = null,
        public readonly ?int $seasonNumber = null,
    ) {
    }
}
