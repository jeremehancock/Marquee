<?php

declare(strict_types=1);

namespace App\Tests\Unit\Asset;

use PHPUnit\Framework\TestCase;

/**
 * A shape tripwire, not a behavior test: this repo has no JS test runner.
 *
 * Hiding a title from the wall must leave the grid alone. Redrawing it looks right
 * on a desktop and loses a phone user's place after several scrolled batches,
 * which nothing else here would notice.
 */
final class WallActionRefreshTest extends TestCase
{
    private function source(string $path): string
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/' . $path);
        self::assertIsString($source);

        return $source;
    }

    private function between(string $source, string $from, string $to): string
    {
        $start = strpos($source, $from);
        self::assertIsInt($start, 'Expected: ' . $from);
        $end = strpos($source, $to, $start + strlen($from));
        self::assertIsInt($end, 'Expected after it: ' . $to);

        return substr($source, $start, $end - $start);
    }

    public function testTheFormDeclaresItsOwnKindOfRefresh(): void
    {
        self::assertStringContainsString(
            'data-refresh="wall"',
            $this->source('templates/partials/gallery_results.html.twig'),
        );
    }

    public function testThatKindReturnsWithoutReloadingTheGrid(): void
    {
        $submit = $this->between($this->source('public/assets/gallery.js'), 'function submitForm(form) {', '// Live search.');
        $branch = $this->between($submit, "                    if (isWall) {\n", 'return null;');

        self::assertStringContainsString("if (answer.status === 'changed') { refreshWallActions(", $branch);
        self::assertStringContainsString("dispatch('gallery:toast'", $branch, 'a failure has only its message');
        self::assertStringNotContainsString('load(', $branch);
    }

    /**
     * The submitted form can be the touch tray's copy, so the cards have to be
     * found in the grid. And the button stays put, or focus on it is lost.
     */
    public function testTheRealCardsAreUpdatedInPlace(): void
    {
        $js = $this->source('public/assets/gallery.js');
        $refresh = $this->between($js, 'function refreshWallActions(form, state) {', 'function setWallAction(');
        $set = $this->between($js, 'function setWallAction(form, hidden) {', '// Every mutation endpoint');

        self::assertStringContainsString("document.querySelector('#results')", $refresh);
        self::assertStringContainsString("setAttribute('value', next)", $set);
        self::assertStringContainsString('button.innerHTML =', $set);
        self::assertStringNotContainsString('replaceWith', $set);
    }

    public function testEveryWordingTheScriptSwapsInIsOnThePage(): void
    {
        $gallery = $this->source('templates/gallery.html.twig');
        foreach (['hide', 'show', 'hide-all', 'show-all'] as $body) {
            self::assertStringContainsString('<template data-wall-body="' . $body . '">', $gallery);
        }
    }
}
