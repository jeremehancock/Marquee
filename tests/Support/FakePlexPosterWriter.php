<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Plex\PlexException;
use App\Plex\PlexPosterWriter;

/**
 * Records the write calls made against it, for asserting export behavior.
 */
final class FakePlexPosterWriter implements PlexPosterWriter
{
    /** @var list<string> */
    public array $uploaded = [];

    /** @var list<string> */
    public array $locked = [];

    /** @var list<string> */
    public array $unlocked = [];

    /**
     * Rating keys whose lock or unlock fails, as Plex refusing the write would.
     *
     * @var list<string>
     */
    public array $refuse = [];

    /** @var list<array{section: string, type: int, rating: string}> */
    public array $labelRemovals = [];

    /** @var list<array{rating: string, poster: string}> */
    public array $selected = [];

    public function uploadPoster(string $ratingKey, string $imageBytes): void
    {
        $this->uploaded[] = $ratingKey;
    }

    public function selectPoster(string $ratingKey, string $posterKey): void
    {
        $this->selected[] = ['rating' => $ratingKey, 'poster' => $posterKey];
    }

    public function lockPoster(string $ratingKey): void
    {
        $this->refuseIfAsked($ratingKey);
        $this->locked[] = $ratingKey;
    }

    public function unlockPoster(string $ratingKey): void
    {
        $this->refuseIfAsked($ratingKey);
        $this->unlocked[] = $ratingKey;
    }

    public function removeOverlayLabel(string $sectionKey, int $plexType, string $ratingKey): void
    {
        $this->labelRemovals[] = ['section' => $sectionKey, 'type' => $plexType, 'rating' => $ratingKey];
    }

    private function refuseIfAsked(string $ratingKey): void
    {
        if (in_array($ratingKey, $this->refuse, true)) {
            throw PlexException::unexpectedResponse();
        }
    }
}
