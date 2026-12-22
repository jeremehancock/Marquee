<?php

declare(strict_types=1);

namespace App\Poster\Source;

use App\Database\PlexItemRecord;

/**
 * What a set would change in this library, for the user to look over first.
 */
final class MatchingSetReview
{
    /**
     * @param list<MatchingSetRow> $rows       items the set has a poster for
     * @param list<PlexItemRecord> $notCovered related items it has none for
     * @param PlexItemRecord       $start      the item the user opened the set from
     */
    public function __construct(
        public readonly array $rows,
        public readonly array $notCovered,
        private readonly PlexItemRecord $start,
    ) {
    }

    /**
     * Whether the set reaches nothing beyond the poster the user already had open.
     */
    public function coversOnlyTheStart(): bool
    {
        return count($this->rows) === 1 && $this->rows[0]->item->ratingKey === $this->start->ratingKey;
    }

    /**
     * Whether the items come from more than one library. The same film in an HD
     * and a 4K library has one title, so without the library's name its two rows
     * could not be told apart.
     */
    public function spansLibraries(): bool
    {
        $libraries = [];
        foreach ($this->rows as $row) {
            $libraries[$row->item->sectionKey . "\0" . $row->item->libraryTitle] = true;
        }

        return count($libraries) > 1;
    }
}
