<?php

declare(strict_types=1);

namespace App\Controller;

use App\Poster\PosterCategory;
use App\Poster\PosterDeletion;
use App\Poster\PosterLibrary;
use App\Support\Flash;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * Poster actions that change the library (currently: delete, which the library
 * allows only for a poster with no Plex link).
 */
final class PosterController
{
    public function __construct(
        private readonly PosterLibrary $library,
        private readonly Flash $flash,
    ) {
    }

    /**
     * @param array<string, string> $args
     */
    public function delete(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $category = PosterCategory::fromSlug($args['category'] ?? '');
        if ($category === null) {
            throw new HttpNotFoundException($request);
        }

        $body = (array) $request->getParsedBody();
        $filename = isset($body['filename']) && is_string($body['filename']) ? $body['filename'] : '';

        match ($this->library->delete($category, $filename)) {
            PosterDeletion::Deleted => $this->flash->add('success', 'Poster deleted.'),
            PosterDeletion::NotFound => $this->flash->add('error', 'That poster could not be deleted.'),
            // Said in full rather than as a bare refusal: the user pressed a
            // button that promised a permanent delete, and the reason is what
            // stops them trying again.
            PosterDeletion::Linked => $this->flash->add(
                'error',
                'That poster is linked to Plex, so the next import would bring it back. '
                . 'It can\'t be deleted from the gallery. If its media has left Plex, remove it from Orphans.',
            ),
        };

        return $response->withHeader('Location', '/library/' . $category->value)->withStatus(302);
    }
}
