<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Reads where a bracket in code closes.
 */
final readonly class BracketReader
{
    /**
     * The offset of the bracket that closes the one at the offset, counting round, curly and square brackets; the
     * length of the text when none closes it.
     */
    public static function closingOf(string $text, int $open): int
    {
        return self::closingAmong($text, $open, '({[', ')}]');
    }

    /**
     * The offset of the brace that closes the one at the offset, counting braces alone; the length of the text when
     * none closes it.
     */
    public static function closingBraceOf(string $text, int $open): int
    {
        return self::closingAmong($text, $open, '{', '}');
    }

    /**
     * The offset where the depth of the given brackets, counted from the offset, falls back to nothing.
     */
    private static function closingAmong(string $text, int $open, string $openers, string $closers): int
    {
        $depth = 0;
        $length = strlen($text);

        for ($position = $open; $position < $length; $position++) {
            $character = $text[$position];

            $depth += (int) str_contains($openers, $character) - (int) str_contains($closers, $character);

            if ($depth === 0) {
                return $position;
            }
        }

        return $length;
    }
}
