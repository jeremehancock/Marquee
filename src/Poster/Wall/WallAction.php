<?php

declare(strict_types=1);

namespace App\Poster\Wall;

/**
 * The hide-or-show button on one poster card.
 *
 * Besides what to offer, it carries who the card is, so that after one press the
 * gallery can also update the other cards on screen that the press changed.
 */
final class WallAction
{
    /**
     * @param list<string> $sets
     */
    public function __construct(
        /** Whether it acts on a collection's movies rather than on one title. */
        public readonly bool $collection,
        /** Whether it is hidden now, so the button offers to show it. */
        public readonly bool $hidden,
        public readonly string $ratingKey,
        /** "movie:603", shared by every copy of a title. Empty when not known. */
        public readonly string $title,
        /** The collections a movie belongs to, as Plex rating keys. */
        public readonly array $sets,
    ) {
    }
}
