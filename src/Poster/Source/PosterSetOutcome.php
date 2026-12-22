<?php

declare(strict_types=1);

namespace App\Poster\Source;

/**
 * How asking for a set went.
 */
enum PosterSetOutcome
{
    case Found;

    /** Found, but the source could not identify everything in it. */
    case Partial;

    /** The set no longer exists, or holds nothing that can be used. */
    case NotFound;

    /** Too many requests; the service asked us to wait. */
    case RateLimited;

    /** The service could not be reached, or rejected the request. */
    case Unavailable;
}
