<?php

declare(strict_types=1);

namespace App\Poster\Source;

/**
 * The answer to asking for a set: the set, or why there is none.
 */
final class PosterSetResult
{
    private function __construct(
        public readonly PosterSetOutcome $outcome,
        public readonly ?PosterSet $set = null,
    ) {
    }

    public static function found(PosterSet $set, bool $partial = false): self
    {
        return new self($partial ? PosterSetOutcome::Partial : PosterSetOutcome::Found, $set);
    }

    public static function failed(PosterSetOutcome $outcome): self
    {
        return new self($outcome);
    }
}
