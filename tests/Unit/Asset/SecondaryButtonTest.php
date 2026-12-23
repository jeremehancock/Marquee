<?php

declare(strict_types=1);

namespace App\Tests\Unit\Asset;

use PHPUnit\Framework\TestCase;

/**
 * A secondary button looks the same wherever it is.
 *
 * It used to be filled with the panel colour, so it was an outline in a dialog and
 * needed a fill of its own over a poster, in a tray and on a card. Those exceptions
 * are how one button came to have three looks.
 */
final class SecondaryButtonTest extends TestCase
{
    /**
     * Every rule in the stylesheet, one entry per selector.
     *
     * @return list<array{string, string}>
     */
    private function rules(): array
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/public/assets/app.css');
        self::assertIsString($source);
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $source);
        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER);

        $rules = [];
        foreach ($matches as $match) {
            foreach (explode(',', $match[1]) as $selector) {
                $rules[] = [trim((string) preg_replace('/\s+/', ' ', $selector)), $match[2]];
            }
        }

        return $rules;
    }

    private function value(string $selector, string $property): string
    {
        foreach ($this->rules() as [$found, $body]) {
            if ($found === $selector
                && preg_match('/(?:^|;)\s*' . preg_quote($property, '/') . ':\s*([^;]+)/', $body, $m) === 1) {
                return trim($m[1]);
            }
        }

        self::fail(sprintf('%s declares no %s.', $selector, $property));
    }

    /**
     * Resolves the forms these rules use: a hex colour, a token, and a mix of the two.
     *
     * @return array{float, float, float}
     */
    private function colour(string $value): array
    {
        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $value, $m) === 1) {
            return [(float) hexdec($m[1]), (float) hexdec($m[2]), (float) hexdec($m[3])];
        }
        if (preg_match('/^var\((--[a-z0-9-]+)\)$/', $value, $m) === 1) {
            return $this->colour($this->value(':root', $m[1]));
        }
        if (preg_match('/^color-mix\(in srgb, (\S+) (\d+)%, (.+)\)$/', $value, $m) === 1) {
            $first = $this->colour($m[1]);
            $second = $this->colour($m[3]);
            $share = (int) $m[2] / 100;

            return [
                $first[0] * $share + $second[0] * (1 - $share),
                $first[1] * $share + $second[1] * (1 - $share),
                $first[2] * $share + $second[2] * (1 - $share),
            ];
        }

        self::fail('Cannot read the colour ' . $value);
    }

    private function luminance(string $value): float
    {
        $linear = array_map(static function (float $channel): float {
            $channel /= 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, $this->colour($value));

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    private function contrast(string $a, string $b): float
    {
        $one = $this->luminance($a);
        $two = $this->luminance($b);

        return (max($one, $two) + 0.05) / (min($one, $two) + 0.05);
    }

    /**
     * Only `.btn` and its variants may fill a button. The cards are allowed their
     * hover, and the header's entries are named .nav-item, so they never match.
     */
    public function testNoPlaceGivesButtonsAFillOfItsOwn(): void
    {
        $checked = 0;
        foreach ($this->rules() as [$selector, $body]) {
            if (preg_match('/\.btn(?![\w])|\.btn--danger|data-action="recheck"/', $selector) !== 1) {
                continue;
            }
            $checked++;
            if (str_starts_with($selector, '.btn') || preg_match('/^\.card__actions .*:(hover|focus-visible)$/', $selector) === 1) {
                continue;
            }
            self::assertDoesNotMatchRegularExpression(
                '/(?:^|;)\s*(background|border-color)/',
                $body,
                $selector . ' recolours a button for one place. Buttons look the same everywhere.',
            );
        }
        self::assertGreaterThan(15, $checked);
    }

    public function testTheFillDiffersFromEverythingAButtonSitsOn(): void
    {
        $fill = $this->colour($this->value('.btn', 'background'));

        foreach (['body', '.panel', '.modal__panel', '.sheet__panel'] as $surface) {
            self::assertNotSame($this->colour($this->value($surface, 'background')), $fill, $surface);
        }
    }

    public function testHoverIsLighterThanRest(): void
    {
        $hover = $this->value(
            ".btn:where(:not(.topnav__desktop *)):not(:disabled):not([aria-disabled='true']):hover",
            'background',
        );

        self::assertGreaterThan($this->luminance($this->value('.btn', 'background')), $this->luminance($hover));
    }

    /** Solid means working and hollow means off, so the two may never share a fill. */
    public function testASwitchedOffButtonDoesNotShareTheWorkingFill(): void
    {
        self::assertNotSame(
            $this->colour($this->value('.btn', 'background')),
            $this->colour($this->value(".btn[aria-disabled='true']", 'background')),
        );
    }

    public function testDeleteCanBeReadOnItsOwnFill(): void
    {
        $label = $this->value('.btn--danger', 'color');
        $hover = ".btn--danger:not(:disabled):not([aria-disabled='true']):hover";

        self::assertGreaterThanOrEqual(4.5, $this->contrast($label, $this->value('.btn--danger', 'background')));
        self::assertGreaterThanOrEqual(4.5, $this->contrast($label, $this->value($hover, 'background')));
    }

    public function testPageNumbersMatchTheButtonsBesideThem(): void
    {
        foreach (['background', 'border'] as $property) {
            self::assertSame($this->value('.btn', $property), $this->value('.pagination__page', $property));
        }
    }
}
