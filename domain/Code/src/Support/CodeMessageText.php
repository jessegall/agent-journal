<?php

declare(strict_types=1);

namespace Domain\Code\Support;

/**
 * The message a comment on lines goes out with: the lines quoted, and under them what was written about them.
 */
final readonly class CodeMessageText
{
    /**
     * The message of the quoted lines and the words about them.
     */
    public static function of(string $block, string $words): string
    {
        return "{$block}\n\n{$words}";
    }

    /**
     * What was written about the lines; the whole message when it no longer starts with quoted lines.
     */
    public static function wordsOf(string $body): string
    {
        $quoted = '/\A[^\n]*\n\n(`{3,})[^\n]*\n.*?\n\1\n\n(.*)\z/s';

        if (preg_match($quoted, $body, $found) === 1) {
            return $found[2];
        }

        return $body;
    }
}
