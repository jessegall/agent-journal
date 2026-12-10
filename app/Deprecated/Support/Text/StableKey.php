<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Text;

/**
 * The grammar of a stable key such as journal-reviewer: lowercase ASCII letters and digits in words joined by single
 * hyphens, 1 to 64 characters. Profile, skill, driver and provider keys share it.
 *
 * @deprecated
 */
final class StableKey
{
    /**
     * A key as a route's parameter pattern matches it.
     */
    public const string ROUTE_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    private const string PATTERN = '/^'.self::ROUTE_PATTERN.'$/D';

    private const int MOST_CHARACTERS = 64;

    public static function isValid(string $text): bool
    {
        return strlen($text) <= self::MOST_CHARACTERS && preg_match(self::PATTERN, $text) === 1;
    }
}
