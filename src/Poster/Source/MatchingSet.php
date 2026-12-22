<?php

declare(strict_types=1);

namespace App\Poster\Source;

use App\Config\LibraryExclusions;
use App\Database\PlexItemRecord;
use App\Database\PlexItemRepository;
use App\Plex\PlexMediaType;
use App\Poster\PosterCategory;
use App\Poster\PosterStorage;

/**
 * Works out which items in the library a set of posters is for.
 *
 * Items are matched by identifier and **never by title**: two works can share a
 * title, and a wrong match here puts a poster on the wrong item. The cost is that
 * an item Plex has no identifier for is not offered.
 *
 * There is one exception, the item the user started from. They opened this very
 * poster for it, so it is paired with that poster whatever its identifier says.
 */
final class MatchingSet
{
    public function __construct(
        private readonly PlexItemRepository $items,
        private readonly PosterStorage $storage,
        private readonly LibraryExclusions $exclusions,
    ) {
    }

    /**
     * Whether the library has another copy of this film to change.
     *
     * A film's set holds one poster, for that film, so opening it is only useful
     * for a second copy, such as a 4K one. Without one it would list just the
     * poster the user is already looking at.
     *
     * @param ?string $tmdbId the film's id, which a search may have just corrected
     */
    public function hasOtherCopies(PlexItemRecord $film, ?string $tmdbId): bool
    {
        if ($tmdbId === null) {
            return false;
        }

        foreach ($this->items->findByTmdbId(PlexMediaType::Movie->value, $tmdbId) as $copy) {
            if ($copy->ratingKey !== $film->ratingKey && $this->isAvailable($copy)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param PlexItemRecord $start      the item the set was opened from
     * @param string         $previewUrl the poster that was being previewed for it
     */
    public function review(PosterSet $set, PlexItemRecord $start, string $previewUrl): MatchingSetReview
    {
        // Rating key => where in the set its poster is. An item is given one
        // poster only, the first that matches, so nothing is changed twice.
        $positions = [];
        /** @var array<string, PlexItemRecord> $matched */
        $matched = [];

        $previewed = $this->positionOf($set, $start, $previewUrl);
        if ($previewed !== null) {
            $positions[$start->ratingKey] = $previewed;
            $matched[$start->ratingKey] = $start;
        }

        // The previewed entry goes first, so that if the set has two posters for
        // one film, other copies of it get the one the user was looking at.
        $order = array_keys($set->items);
        if ($previewed !== null) {
            $order = [$previewed, ...array_values(array_diff($order, [$previewed]))];
        }
        foreach ($order as $position) {
            foreach ($this->identified($set->items[$position]) as $item) {
                if (!isset($matched[$item->ratingKey])) {
                    $positions[$item->ratingKey] = $position;
                    $matched[$item->ratingKey] = $item;
                }
            }
        }

        $collections = $this->collectionsHolding($matched);
        foreach ($collections as $collection) {
            $position = $this->positionForCollection($set, $collection);
            if (
                $position !== null
                && !isset($matched[$collection->ratingKey])
                && $this->belongsWith($set, $collection, $start, $matched)
            ) {
                $positions[$collection->ratingKey] = $position;
                $matched[$collection->ratingKey] = $collection;
            }
        }

        // Back into the set's own order, which puts a show or a collection before
        // what belongs to it.
        asort($positions);

        $rows = [];
        foreach ($positions as $ratingKey => $position) {
            // PHP turns a numeric string key into an int.
            $item = $matched[(string) $ratingKey];
            if ($this->isAvailable($item)) {
                $rows[] = new MatchingSetRow(
                    $item,
                    $set->items[$position]->poster,
                    $this->startsSelected($item, $start, $set->items[$position]),
                );
            }
        }

        return new MatchingSetReview($rows, $this->notCovered($set, $matched), $start);
    }

    /**
     * Where in the set the previewed poster is, or null when it is no longer
     * there. An entry of the item's own type is preferred, in case the set uses
     * one image for a collection and for a film in it.
     */
    private function positionOf(PosterSet $set, PlexItemRecord $start, string $previewUrl): ?int
    {
        $found = null;
        foreach ($set->items as $position => $entry) {
            if ($entry->poster->url !== $previewUrl) {
                continue;
            }
            if ($entry->mediaType->value === $start->mediaType) {
                return $position;
            }
            $found ??= $position;
        }

        return $found;
    }

    /**
     * The library items an entry names by identifier. A collection has none, and
     * is found through its films instead.
     *
     * @return list<PlexItemRecord>
     */
    private function identified(PosterSetItem $entry): array
    {
        if ($entry->tmdbId === null) {
            return [];
        }

        return match ($entry->mediaType) {
            PlexMediaType::Movie, PlexMediaType::Show
                => $this->items->findByTmdbId($entry->mediaType->value, $entry->tmdbId),
            // Not a truthiness test: season 0 is Specials.
            PlexMediaType::Season => $entry->seasonNumber === null
                ? []
                : $this->items->findSeasons($entry->tmdbId, $entry->seasonNumber),
            PlexMediaType::Collection => [],
        };
    }

    /**
     * The Plex collections that hold at least one of the matched films. That alone
     * does not make one worth offering: see belongsWith().
     *
     * @param array<string, PlexItemRecord> $matched
     *
     * @return list<PlexItemRecord>
     */
    private function collectionsHolding(array $matched): array
    {
        $collections = [];
        foreach ($matched as $item) {
            if ($item->mediaType !== PlexMediaType::Movie->value) {
                continue;
            }
            foreach ($item->setKeys as $key) {
                $collection = $collections[$key] ?? $this->items->findByRatingKey($key);
                if ($collection !== null && $collection->mediaType === PlexMediaType::Collection->value) {
                    $collections[$key] = $collection;
                }
            }
        }

        return array_values($collections);
    }

    /**
     * Whether a collection found through its films is one the set is for, rather
     * than the user's own mix, such as a genre or an actor, that shares a film.
     *
     * Its name agreeing settles it. Otherwise the set has to match more than half
     * of its films, which is how a collection the user renamed is still found.
     * Exactly half is not enough: a two-film mix sharing one film is still a mix.
     *
     * The user may have started from the collection itself. It is normally paired
     * with the previewed poster before this is asked, but not when that poster has
     * since left the set.
     *
     * @param array<string, PlexItemRecord> $matched
     */
    private function belongsWith(PosterSet $set, PlexItemRecord $collection, PlexItemRecord $start, array $matched): bool
    {
        if ($collection->ratingKey === $start->ratingKey || $this->isNamedInSet($set, $collection)) {
            return true;
        }

        // The collection's own record comes back too, so only films are counted.
        $films = array_filter(
            $this->items->findBySetKey($collection->ratingKey),
            static fn (PlexItemRecord $item): bool => $item->mediaType === PlexMediaType::Movie->value,
        );
        $covered = array_filter(
            $films,
            static fn (PlexItemRecord $film): bool => isset($matched[$film->ratingKey]),
        );

        return count($covered) * 2 > count($films);
    }

    /**
     * The collection poster for a Plex collection: the one whose name agrees, else
     * the first the set has. Whether to offer it at all is belongsWith()'s answer.
     */
    private function positionForCollection(PosterSet $set, PlexItemRecord $collection): ?int
    {
        $first = null;
        foreach ($set->items as $position => $entry) {
            if ($entry->mediaType !== PlexMediaType::Collection) {
                continue;
            }
            if ($this->sameName($collection->title, $entry->title)) {
                return $position;
            }
            $first ??= $position;
        }

        return $first;
    }

    /**
     * Everything starts ticked except a collection offered only because the set
     * matched most of its films. "Neo's Films" may well be The Matrix Collection
     * renamed, but that is a guess, so its poster is not replaced unless the user
     * says so.
     */
    private function startsSelected(PlexItemRecord $item, PlexItemRecord $start, PosterSetItem $entry): bool
    {
        return $item->mediaType !== PlexMediaType::Collection->value
            || $item->ratingKey === $start->ratingKey
            || $this->sameName($item->title, $entry->title);
    }

    /**
     * Whether two collection names agree, ignoring case, punctuation, spacing and
     * a trailing "Collection".
     */
    private function sameName(string $one, string $other): bool
    {
        $name = $this->plainName($one);

        return $name !== '' && $name === $this->plainName($other);
    }

    private function plainName(string $name): string
    {
        $name = mb_strtolower($name);
        $name = preg_replace('/[^\p{L}\p{M}\p{N}]+collection[^\p{L}\p{M}\p{N}]*$/u', '', $name) ?? $name;

        return preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', $name) ?? $name;
    }

    /**
     * Items that belong with the matched ones and that the set has no poster for:
     * the rest of a show, or the other films in a collection of the same name.
     *
     * An item whose identifier was never recorded is left out rather than listed,
     * because the set may well have a poster for it and "not in this set" could
     * be untrue. A season needs only its number, since Plex says which show it
     * belongs to.
     *
     * @param array<string, PlexItemRecord> $matched
     *
     * @return list<PlexItemRecord>
     */
    private function notCovered(PosterSet $set, array $matched): array
    {
        $missing = [];
        foreach ($this->relatedTo($set, $matched) as $item) {
            if (
                !isset($matched[$item->ratingKey])
                && $this->isKnownToBeMissing($set, $item)
                && $this->isAvailable($item)
            ) {
                $missing[$item->ratingKey] = $item;
            }
        }

        return array_values($missing);
    }

    /**
     * @param array<string, PlexItemRecord> $matched
     *
     * @return list<PlexItemRecord>
     */
    private function relatedTo(PosterSet $set, array $matched): array
    {
        $keys = [];
        foreach ($matched as $item) {
            $type = PlexMediaType::fromString($item->mediaType);
            if ($type === PlexMediaType::Show) {
                $keys[] = $item->ratingKey;
            } elseif ($type === PlexMediaType::Season) {
                array_push($keys, ...$item->setKeys);
            } elseif ($type === PlexMediaType::Collection && $this->isNamedInSet($set, $item)) {
                $keys[] = $item->ratingKey;
            }
        }

        $related = [];
        foreach (array_unique($keys) as $key) {
            array_push($related, ...$this->items->findBySetKey($key));
        }

        return $related;
    }

    private function isNamedInSet(PosterSet $set, PlexItemRecord $collection): bool
    {
        foreach ($set->items as $entry) {
            if (
                $entry->mediaType === PlexMediaType::Collection
                && $this->sameName($collection->title, $entry->title)
            ) {
                return true;
            }
        }

        return false;
    }

    private function isKnownToBeMissing(PosterSet $set, PlexItemRecord $item): bool
    {
        $type = PlexMediaType::fromString($item->mediaType);
        if ($type === null || $type === PlexMediaType::Collection) {
            return false;
        }
        if ($type === PlexMediaType::Season ? $item->seasonNumber === null : $item->tmdbId === null) {
            return false;
        }

        foreach ($set->items as $entry) {
            if ($entry->mediaType !== $type) {
                continue;
            }
            if ($type === PlexMediaType::Season
                ? $entry->seasonNumber === $item->seasonNumber
                : $entry->tmdbId === $item->tmdbId
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the item can be offered at all: its library is not one Marquee is
     * told to ignore, and there is a poster on disk to replace. A library excluded
     * after it was imported still has its items recorded.
     */
    private function isAvailable(PlexItemRecord $item): bool
    {
        $category = PosterCategory::fromSlug($item->category);

        return $category !== null
            && !$this->exclusions->isExcluded($item->libraryTitle)
            && $this->storage->exists($category, $item->filename);
    }
}
