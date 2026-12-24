<?php

declare(strict_types=1);

namespace App\Poster\Wall;

use App\Plex\PlexMediaType;
use App\Poster\NaturalOrder;

/**
 * Every title hidden from the wall, and the one rule for whether something is.
 *
 * Indexed by both identities, because the gallery and the wall ask about every
 * poster they hold and a scan of the list per poster would grow with both.
 */
final class HiddenTitles
{
    /** @var array<array-key, true> keyed by rating key */
    private readonly array $byRatingKey;

    /** @var array<string, true> keyed by "type:tmdb id" */
    private readonly array $byTmdbId;

    /**
     * @param list<HiddenTitle> $titles
     */
    public function __construct(private readonly array $titles = [])
    {
        $byRatingKey = [];
        $byTmdbId = [];
        foreach ($titles as $title) {
            $byRatingKey[$title->ratingKey] = true;
            if ($title->tmdbId !== null) {
                $byTmdbId[self::tmdbKey($title->type, $title->tmdbId)] = true;
            }
        }

        $this->byRatingKey = $byRatingKey;
        $this->byTmdbId = $byTmdbId;
    }

    public function isEmpty(): bool
    {
        return $this->titles === [];
    }

    public function contains(PlexMediaType $type, string $ratingKey, ?string $tmdbId): bool
    {
        return isset($this->byRatingKey[$ratingKey])
            || ($tmdbId !== null && isset($this->byTmdbId[self::tmdbKey($type, $tmdbId)]));
    }

    /**
     * @return list<HiddenTitle>
     */
    public function all(): array
    {
        return $this->titles;
    }

    /**
     * In alphabetical order, for a list someone reads.
     *
     * @return list<HiddenTitle>
     */
    public function alphabetical(): array
    {
        $titles = $this->titles;
        usort($titles, static fn (HiddenTitle $a, HiddenTitle $b): int => strcmp(
            NaturalOrder::key(mb_strtolower($a->title)),
            NaturalOrder::key(mb_strtolower($b->title)),
        ));

        return $titles;
    }

    /**
     * With these hidden as well.
     *
     * A title already hidden under another rating key gains no second entry: it
     * is one title, and Settings would list it twice. An entry for the very same
     * item is replaced, so its name and TMDB id are the current ones.
     *
     * @param list<HiddenTitle> $hide
     */
    public function with(array $hide): self
    {
        $titles = $this->titles;
        foreach ($hide as $title) {
            $known = false;
            foreach ($titles as $i => $existing) {
                if ($existing->ratingKey === $title->ratingKey) {
                    $titles[$i] = $title;
                    $known = true;
                } elseif ($existing->isSameTitleAs($title)) {
                    $known = true;
                }
            }
            if (!$known) {
                $titles[] = $title;
            }
        }

        return new self($titles);
    }

    /**
     * Without any entry that matches one of these, so no copy is left hidden.
     *
     * @param list<HiddenTitle> $show
     */
    public function without(array $show): self
    {
        $remaining = array_filter(
            $this->titles,
            static function (HiddenTitle $title) use ($show): bool {
                foreach ($show as $shown) {
                    if ($title->isSameTitleAs($shown)) {
                        return false;
                    }
                }

                return true;
            },
        );

        return new self(array_values($remaining));
    }

    private static function tmdbKey(PlexMediaType $type, string $tmdbId): string
    {
        return $type->value . ':' . $tmdbId;
    }
}
