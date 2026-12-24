<?php

declare(strict_types=1);

namespace App\Poster\Wall;

use RuntimeException;

/**
 * A change to the hidden titles could not be written, so nothing changed.
 */
final class HiddenTitlesNotStored extends RuntimeException
{
}
