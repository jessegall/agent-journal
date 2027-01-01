<?php

declare(strict_types=1);

namespace App\Engine\Texts;

/**
 * Words from elsewhere as a quote, with every line marked, so none reads as words of the journal.
 */
final class QuotedLines
{
    /**
     * Every way to end a line.
     */
    private const string LINE_ENDS = '/\R|[\x{0085}\x{2028}\x{2029}]/u';

    /**
     * The words with every line quoted.
     */
    public static function of(string $words): string
    {
        $lines = preg_split(self::LINE_ENDS, mb_scrub($words)) ?: [];
        $quoted = array_map(static fn (string $line): string => rtrim("> {$line}"), $lines);

        return implode("\n", $quoted);
    }
}
