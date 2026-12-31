<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * One style of text a design system names, as sizes that are safe to draw with.
 */
final readonly class SystemTextStyle
{
    /**
     * The most styles read from the file.
     */
    private const int LIMIT = 40;

    private const string NAME = '/\A[A-Za-z0-9 _-]{1,48}\z/';

    private const string SIZE = '/\A\d{1,3}(\.\d{1,2})?(px|rem|em)\z/';

    private const int SAMPLE_LIMIT = 80;

    /**
     * @param  string  $name
     * @param  string  $size  such as 13px
     * @param  int  $weight
     * @param  bool  $isMono  whether it is set in the font for code
     * @param  Option<string>  $sample  the words the file asks to show
     */
    public function __construct(
        public string $name,
        public string $size,
        public int $weight,
        public bool $isMono,
        public Option $sample = new None(),
    ) {}

    /**
     * The styles of `type.groups`, or else one for each size of `textSize`.
     *
     * @param  array<array-key, mixed>  $tokens
     * @return list<self>
     */
    public static function allOf(array $tokens): array
    {
        $styles = [];
        $groups = $tokens['type']['groups'] ?? [];

        $listedGroups = is_array($groups) ? $groups : [];

        foreach ($listedGroups as $group) {
            $isMono = is_array($group) && ($group['family'] ?? null) === 'mono';
            $listed = is_array($group) && is_array($group['styles'] ?? null) ? $group['styles'] : [];

            foreach ($listed as $style) {
                $styles = [...$styles, ...self::styleOf($style, 'fontSize', $isMono)];
            }
        }

        if ($styles !== []) {
            return array_slice($styles, 0, self::LIMIT);
        }

        $sizes = $tokens['textSize']['tokens'] ?? [];

        $listedSizes = is_array($sizes) ? $sizes : [];

        foreach ($listedSizes as $size) {
            $styles = [...$styles, ...self::styleOf($size, 'value', false)];
        }

        return array_slice($styles, 0, self::LIMIT);
    }

    /**
     * The style as a list of one; empty when it lacks a name or a size.
     *
     * @param  mixed  $style
     * @param  string  $sizeKey
     * @param  bool  $isMono
     * @return list<self>
     */
    private static function styleOf(mixed $style, string $sizeKey, bool $isMono): array
    {
        foreach (self::textAt($style, 'name', self::NAME) as $name) {
            foreach (self::textAt($style, $sizeKey, self::SIZE) as $size) {
                $weight = (int) ($style['fontWeight'] ?? 400);
                $sample = self::sample($style);

                return [new self($name, $size, min(900, max(100, $weight)), $isMono, $sample)];
            }
        }

        return [];
    }

    /**
     * The text of the style under the key, when it has the asked shape.
     *
     * @param  mixed  $style
     * @param  string  $key
     * @param  string  $shape
     * @return Option<string>
     */
    private static function textAt(mixed $style, string $key, string $shape): Option
    {
        $given = is_array($style) ? $style[$key] ?? null : null;

        return Option::fromValue($given)
            ->filter(static fn (mixed $text): bool => is_string($text) && preg_match($shape, $text) === 1);
    }

    /**
     * The sample text of the style, cut to its limit, when it gives one.
     *
     * @param  mixed  $style
     * @return Option<string>
     */
    private static function sample(mixed $style): Option
    {
        if (! is_string($style['sample'] ?? null)) {
            return new None();
        }

        return new Some(mb_substr($style['sample'], 0, self::SAMPLE_LIMIT));
    }
}
