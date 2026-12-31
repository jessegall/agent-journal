<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Questions about how a name begins.
 */
final class NameStart
{
    /**
     * Whether the name is one of the words with a further word after it, such as onSaved for "on".
     *
     * @param  list<string>  $words
     */
    public static function isWordBefore(string $name, array $words): bool
    {
        return array_any(
            $words,
            static fn (string $word): bool => str_starts_with($name, $word) && ctype_upper(substr($name, strlen($word), 1)),
        );
    }

    /**
     * Whether the name begins with one of the starts.
     *
     * @param  list<string>  $starts
     */
    public static function isAnyOf(string $name, array $starts): bool
    {
        return array_any($starts, static fn (string $start): bool => str_starts_with($name, $start));
    }
}
