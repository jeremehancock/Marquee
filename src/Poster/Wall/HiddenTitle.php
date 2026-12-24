<?php

declare(strict_types=1);

namespace App\Poster\Wall;

use App\Plex\PlexMediaType;

/**
 * One movie or TV show the user chose to keep off the Poster Wall.
 *
 * It is identified twice over, and either identity is enough. The rating key is
 * the exact Plex item, and is the only identity for something Plex has not
 * matched. The media type with the TMDB id is the title itself, which is what
 * still recognises it after Plex gives it a new rating key, and what recognises
 * the same film in a second library. The type has to be part of that: TMDB
 * numbers movies and shows separately, so one number can be both.
 *
 * The title is only what Settings calls it. It is kept here because a hidden
 * title can outlive its poster and its database row, and never identifies
 * anything.
 */
final class HiddenTitle
{
    public function __construct(
        public readonly string $ratingKey,
        public readonly PlexMediaType $type,
        public readonly ?string $tmdbId,
        public readonly string $title,
    ) {
    }

    public function isSameTitleAs(self $other): bool
    {
        return $this->ratingKey === $other->ratingKey
            || ($this->tmdbId !== null && $this->type === $other->type && $this->tmdbId === $other->tmdbId);
    }

    /**
     * @return array{rating_key: string, type: string, tmdb_id: string|null, title: string}
     */
    public function toArray(): array
    {
        return [
            'rating_key' => $this->ratingKey,
            'type' => $this->type->value,
            'tmdb_id' => $this->tmdbId,
            'title' => $this->title,
        ];
    }

    /**
     * The entry a stored value describes, or null when it does not describe one.
     */
    public static function fromStored(mixed $value): ?self
    {
        if (!is_array($value)) {
            return null;
        }

        $ratingKey = $value['rating_key'] ?? null;
        $type = $value['type'] ?? null;
        $tmdbId = $value['tmdb_id'] ?? null;
        $title = $value['title'] ?? null;

        $mediaType = is_string($type) ? PlexMediaType::fromString($type) : null;
        if (!is_string($ratingKey) || $ratingKey === '' || $mediaType === null) {
            return null;
        }

        return new self(
            $ratingKey,
            $mediaType,
            is_string($tmdbId) && $tmdbId !== '' ? $tmdbId : null,
            is_string($title) && $title !== '' ? $title : 'Untitled',
        );
    }
}
