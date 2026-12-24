<?php

declare(strict_types=1);

namespace App\Poster\Wall;

use App\Plex\PlexClient;
use App\Plex\PlexException;
use App\Plex\PlexMediaType;
use App\Plex\PlexSession;
use App\Plex\PlexSessionType;

/**
 * Turns active Plex playback into the wall's now-playing tiles: one tile per
 * qualifying session, in Plex's order, with music and unrecognised sessions
 * dropped. Sessions are never merged, so two people watching the same title
 * yield two tiles. A title hidden from the wall is dropped as well; for an
 * episode that means its show.
 *
 * Detection must never break the wall: an unconfigured or unreachable Plex
 * server yields no tiles, and the wall falls back to its random rotation.
 */
final class NowPlayingService
{
    public function __construct(
        private readonly PlexClient $plex,
        private readonly StreamToken $token,
        private readonly WallVisibility $visibility,
    ) {
    }

    /**
     * @return list<NowPlayingTile>
     */
    public function tiles(): array
    {
        if (!$this->plex->isConfigured()) {
            return [];
        }

        try {
            $sessions = $this->plex->sessions();
        } catch (PlexException) {
            return [];
        }

        $tiles = [];
        foreach ($sessions as $session) {
            if (!$session->type->isVideo() || $this->isHidden($session)) {
                continue;
            }
            $tiles[] = NowPlayingTile::fromSession($session, $this->token);
        }

        return $tiles;
    }

    /**
     * Live TV is not a library title, so there is nothing it could match.
     */
    private function isHidden(PlexSession $session): bool
    {
        $type = match ($session->type) {
            PlexSessionType::Movie => PlexMediaType::Movie,
            PlexSessionType::Episode => PlexMediaType::Show,
            default => null,
        };

        return $type !== null
            && $session->ratingKey !== null
            && $this->visibility->isPlexItemHidden($type, $session->ratingKey);
    }
}
