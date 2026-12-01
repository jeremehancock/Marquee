<?php

declare(strict_types=1);

namespace App\Poster;

/**
 * What became of a request to delete a poster from the gallery.
 *
 * Linked is a refusal, not a failure. A poster that a Plex item mapping records
 * would be downloaded again by the next import, which finds the item with no
 * record and treats it as new, so deleting it would not last. Only an unlinked
 * poster can be deleted from the gallery; one whose Plex item is gone is removed
 * from the Orphans screen instead.
 */
enum PosterDeletion
{
    case Deleted;
    case NotFound;
    case Linked;
}
