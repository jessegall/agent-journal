<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use Illuminate\Support\Str;

/**
 * What the spellings of one metric name share, and what names that are nearly the same share.
 */
final readonly class MetricKey
{
    /**
     * A word at the end of a name that says nothing about what is counted.
     */
    private const string FILLER = 'count';

    /**
     * The name without capitals, spaces, hyphens and underscores.
     */
    public static function of(string $name): string
    {
        return implode(self::wordsOf($name));
    }

    /**
     * The key of the name without a trailing "count" and with each word in the singular.
     */
    public static function closeTo(string $name): string
    {
        $words = self::wordsOf($name);

        if (count($words) > 1 && end($words) === self::FILLER) {
            array_pop($words);
        }

        return implode(array_map(Str::singular(...), $words));
    }

    /**
     * @param  string  $name
     * @return list<string>
     */
    private static function wordsOf(string $name): array
    {
        return array_values(array_filter(Str::of($name)->lower()->split('/[\s\-_]+/u')->all()));
    }
}
