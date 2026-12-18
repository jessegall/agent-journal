<?php

declare(strict_types=1);

namespace App\Engine\Parsing;

/**
 * Removes every match of a regular expression from a text.
 */
final class MatchRemover
{
    /**
     * The text without the parts the pattern matches; empty when the pattern cannot be run.
     */
    public static function remove(string $pattern, string $text): string
    {
        $pieces = preg_split($pattern, $text);

        if ($pieces === false) {
            return implode([]);
        }

        return implode($pieces);
    }
}
