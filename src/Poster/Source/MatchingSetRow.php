<?php

declare(strict_types=1);

namespace App\Poster\Source;

use App\Database\PlexItemRecord;

/**
 * One library item a set has a poster for, and that poster.
 */
final class MatchingSetRow
{
    /**
     * @param bool $selected whether it starts out ticked in the review
     */
    public function __construct(
        public readonly PlexItemRecord $item,
        public readonly PosterCandidate $poster,
        public readonly bool $selected,
    ) {
    }
}
