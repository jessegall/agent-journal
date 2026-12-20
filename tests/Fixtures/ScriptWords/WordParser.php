<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use Domain\Scripts\Attributes\Keyword;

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
        return str_starts_with($text, 'SHOUT') || str_starts_with($text, Keyword::of(ShoutKeyword::class)->words);
    }
}
