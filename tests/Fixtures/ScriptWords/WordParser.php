<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

/**
 * A parser that writes a word of the language itself, and one that asks the keyword.
 */
final readonly class WordParser
{
    /**
     * Whether the text starts with the word.
     */
    public function isShout(string $text): bool
    {
        return str_starts_with($text, 'SHOUT') || str_starts_with($text, ShoutKeyword::words());
    }
}
