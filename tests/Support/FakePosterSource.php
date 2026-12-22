<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Poster\Source\PosterQuery;
use App\Poster\Source\PosterSearchOutcome;
use App\Poster\Source\PosterSearchResult;
use App\Poster\Source\PosterSetOutcome;
use App\Poster\Source\PosterSetReference;
use App\Poster\Source\PosterSetResult;
use App\Poster\Source\PosterSource;

/**
 * A poster source that returns a fixed result and records what it was asked for.
 */
final class FakePosterSource implements PosterSource
{
    public ?PosterQuery $asked = null;

    public ?PosterSetReference $askedForSet = null;

    public function __construct(
        private readonly PosterSearchResult $result = new PosterSearchResult(PosterSearchOutcome::NoMatch),
        private readonly ?PosterSetResult $setResult = null,
    ) {
    }

    public function find(PosterQuery $query): PosterSearchResult
    {
        $this->asked = $query;

        return $this->result;
    }

    public function set(PosterSetReference $reference): PosterSetResult
    {
        $this->askedForSet = $reference;

        return $this->setResult ?? PosterSetResult::failed(PosterSetOutcome::NotFound);
    }
}
