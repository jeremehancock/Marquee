<?php

declare(strict_types=1);

namespace App\Controller;

use App\Poster\PosterCategory;
use App\Poster\Wall\HiddenTitlesNotStored;
use App\Poster\Wall\WallVisibility;
use App\Support\Flash;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * Hides a title from the Poster Wall, or shows it again.
 *
 * The request says which it wants, never "the opposite of now", so a page that is
 * out of date or a double press cannot do the reverse of what its button said.
 */
final class WallVisibilityController
{
    private const HIDE = 'hide';
    private const SHOW = 'show';

    public function __construct(
        private readonly WallVisibility $visibility,
        private readonly Flash $flash,
    ) {
    }

    /**
     * @param array<string, string> $args
     */
    public function change(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $category = PosterCategory::fromSlug($args['category'] ?? '');
        if ($category === null) {
            throw new HttpNotFoundException($request);
        }

        $body = (array) $request->getParsedBody();
        $filename = isset($body['filename']) && is_string($body['filename']) ? $body['filename'] : '';

        [$changed, $message] = $this->apply($category, $filename, $body['state'] ?? null);

        // The gallery asks for JSON and gets this request's own outcome. A flash
        // would not do for it: there is one per session, so hiding two posters
        // quickly could hand one request the other's result, and the wrong card
        // would change. The redirect is for a browser without scripting.
        if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            $response->getBody()->write(json_encode(
                ['status' => $changed ? 'changed' : 'failed', 'message' => $message],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
            ));

            return $response->withHeader('Content-Type', 'application/json');
        }

        $this->flash->add($changed ? 'success' : 'error', $message);

        return $response->withHeader('Location', '/library/' . $category->value)->withStatus(302);
    }

    /**
     * @return array{bool, string} whether it was stored, and what to tell the user
     */
    private function apply(PosterCategory $category, string $filename, mixed $state): array
    {
        if ($state !== self::HIDE && $state !== self::SHOW) {
            return [false, 'That poster could not be changed on the wall.'];
        }

        $hide = $state === self::HIDE;
        $titles = $this->visibility->titlesFor($category, $filename);
        if ($titles === []) {
            return [false, $category === PosterCategory::Collections
                ? 'Marquee has no movies recorded for that collection, so there is nothing to hide or show.'
                : 'Only a movie or TV show linked to Plex can be hidden from the wall or shown on it.'];
        }

        try {
            $hide ? $this->visibility->hide($titles) : $this->visibility->show($titles);
        } catch (HiddenTitlesNotStored) {
            return [false, $hide
                ? 'That could not be saved, so nothing was hidden from the wall.'
                : 'That could not be saved, so nothing was put back on the wall.'];
        }

        $outcome = $hide ? 'hidden from the wall' : 'shown on the wall';
        if ($category !== PosterCategory::Collections) {
            return [true, ucfirst($outcome) . '.'];
        }

        $count = count($titles);

        return [true, sprintf(
            '%d %s in this collection %s now %s.',
            $count,
            $count === 1 ? 'movie' : 'movies',
            $count === 1 ? 'is' : 'are',
            $outcome,
        )];
    }
}
