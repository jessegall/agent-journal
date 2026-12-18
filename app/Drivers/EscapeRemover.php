<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Parsing\MatchRemover;

/**
 * Takes the colours and the cursor moves out of what a program printed in a terminal, so its words can be searched.
 */
final class EscapeRemover
{
    /**
     * The escapes that move the cursor right along its line, which show as a gap between words.
     */
    private const string GAPS = '/\x1b\[[0-9]*[CG]/';

    /**
     * The escapes.
     */
    private const string ESCAPES = '/\x1b\[[0-9;?]*[A-Za-z]/';

    /**
     * The same text without its escape codes, each move along the line a space.
     */
    public static function plainTextOf(string $output): string
    {
        $spaced = (string) preg_replace(self::GAPS, ' ', $output);

        return MatchRemover::remove(self::ESCAPES, $spaced);
    }
}
