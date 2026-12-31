<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What the names and values of a design system's colours say about how to show them.
 */
final readonly class SystemColourReading
{
    private const array GROUNDS = ['bg', 'background', 'surface', 'paper', 'page', 'canvas'];

    private const array INKS = ['text', 'ink', 'foreground', 'fg'];

    /**
     * The key of the group of the colours that share their start with no other; no name starts so.
     */
    public const string REST = '*';

    private const string HEX = '/\A#(?:([0-9a-f]{3})[0-9a-f]?|([0-9a-f]{6})(?:[0-9a-f]{2})?)\z/i';

    /**
     * How a swatch is drawn: as words, as a line or filled.
     */
    public function lookOf(string $name): string
    {
        return match (true) {
            preg_match('/\A(text|on|ink)(-|\z)|-text\z/i', $name) === 1 => 'word',
            preg_match('/\A(border|line|focus)(-|\z)|-line\z/i', $name) === 1 => 'line',
            default => 'fill',
        };
    }

    /**
     * The colours grouped by the start of their name; a start only one colour has stands under the group of the rest,
     * which comes last.
     *
     * @param  list<string>  $names
     * @return array<string, list<string>> the names of each group by its start, the rest under REST
     */
    public function grouped(array $names): array
    {
        $starts = [];

        foreach ($names as $name) {
            $starts[$this->startOf($name)][] = $name;
        }

        $groups = array_filter($starts, static fn (array $members): bool => count($members) > 1);
        $rest = array_values(array_filter($names, fn (string $name): bool => ! isset($groups[$this->startOf($name)])));

        if ($rest !== []) {
            $groups[self::REST] = $rest;
        }

        return $groups;
    }

    /**
     * The ground of a theme: the colour named for it, or else the lightest one, the darkest in a dark theme.
     *
     * @param  array<string, string>  $colours  each value by its name
     * @param  string  $theme
     * @return string
     */
    public function groundOf(array $colours, string $theme): string
    {
        $fallback = $this->isDark($theme) ? '#111111' : '#ffffff';

        return $this->namedIn($colours, self::GROUNDS)
            ->orElse($this->extremeOf($colours, $this->isDark($theme)))
            ->getOrElse($fallback);
    }

    /**
     * The ink of a theme: the colour named for it, or else the one furthest from the ground.
     *
     * @param  array<string, string>  $colours
     * @param  string  $theme
     * @return string
     */
    public function inkOf(array $colours, string $theme): string
    {
        $fallback = $this->isDark($theme) ? '#f4f4f4' : '#111111';

        return $this->namedIn($colours, self::INKS)
            ->orElse($this->extremeOf($colours, ! $this->isDark($theme)))
            ->getOrElse($fallback);
    }

    /**
     * Black or white, whichever reads better on the colour.
     */
    public function readableOn(string $colour): string
    {
        return $this->lightnessOf($colour)->filter(static fn (float $light): bool => $light > 0.55)->isDefined()
            ? '#111111'
            : '#ffffff';
    }

    /**
     * How light a colour in hex is, from 0 to 1; none for another way of writing it.
     *
     * @param  string  $colour
     * @return Option<float>
     */
    public function lightnessOf(string $colour): Option
    {
        if (preg_match(self::HEX, $colour, $found) !== 1) {
            return new None();
        }

        $hex = Option::fromArraysValue($found, 2)->getOrCall(
            static fn (): string => $found[1][0].$found[1][0].$found[1][1].$found[1][1].$found[1][2].$found[1][2],
        );

        [$red, $green, $blue] = array_map(hexdec(...), str_split($hex, 2));

        return Option::fromValue((0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255);
    }

    /**
     * Whether the name of the theme says it is a dark one.
     */
    private function isDark(string $theme): bool
    {
        return str_contains(mb_strtolower($theme), 'dark') || str_contains(mb_strtolower($theme), 'night');
    }

    /**
     * The first word of the name, in lower case.
     */
    private function startOf(string $name): string
    {
        return mb_strtolower(explode('-', $name)[0]);
    }

    /**
     * @param  array<string, string>  $colours
     * @param  list<string>  $names
     * @return Option<string>
     */
    private function namedIn(array $colours, array $names): Option
    {
        foreach ($names as $name) {
            $colour = Option::fromValue($colours[$name] ?? null);

            if ($colour->isDefined()) {
                return $colour;
            }
        }

        return new None();
    }

    /**
     * The darkest or the lightest of the colours that are written in hex.
     *
     * @param  array<string, string>  $colours
     * @param  bool  $isDarkest
     * @return Option<string>
     */
    private function extremeOf(array $colours, bool $isDarkest): Option
    {
        $found = [];

        foreach ($colours as $colour) {
            foreach ($this->lightnessOf($colour) as $light) {
                $found[$colour] = $light;
            }
        }

        if ($found === []) {
            return new None();
        }

        if ($isDarkest) {
            asort($found);
        } else {
            arsort($found);
        }

        return Option::fromValue((string) array_key_first($found));
    }
}
