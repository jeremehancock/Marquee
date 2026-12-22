<?php

declare(strict_types=1);

namespace App\Poster\Source;

/**
 * Names one set of posters, so it can be asked for. The type travels with the id
 * because the poster source needs both to find a set.
 */
final class PosterSetReference
{
    public function __construct(
        public readonly int $id,
        public readonly PosterSetType $type,
    ) {
    }

    /**
     * Read a reference from values that came from outside, or null when they do
     * not name a set. Accepts the id as a number or as digits, because it arrives
     * as the first from the poster source and as the second from a query string.
     */
    public static function parse(mixed $id, mixed $type): ?self
    {
        if (is_string($id)) {
            // Rejects a value too long to be an int, which a cast would change
            // into a different number.
            $id = filter_var($id, FILTER_VALIDATE_INT);
        }
        $parsed = is_string($type) ? PosterSetType::tryFrom($type) : null;

        return is_int($id) && $id >= 1 && $parsed !== null ? new self($id, $parsed) : null;
    }
}
