<?php

declare(strict_types=1);

namespace App\Poster\Source;

/**
 * A set of posters made by one person to match each other.
 *
 * `$creator` is not optional. That person has to be named wherever their posters
 * can be applied, so a set without a name is one that cannot be shown.
 */
final class PosterSet
{
    /**
     * @param list<PosterSetItem> $items in the order the source sent them
     */
    public function __construct(
        public readonly string $creator,
        public readonly array $items,
        public readonly ?string $page = null,
    ) {
    }
}
