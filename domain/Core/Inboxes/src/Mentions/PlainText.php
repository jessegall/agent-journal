<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use Illuminate\Support\Str;

/**
 * Makes two texts comparable: lowercase, without accents, and only the letters, digits and the spaces between them.
 */
final readonly class PlainText
{
    /**
     * A word, or a number with the point or comma inside it.
     */
    private const string WORD = '~\d+(?:[.,]\d+)+|[a-z0-9]+~';

    /**
     * The text as it is compared.
     */
    public static function of(string $text): string
    {
        return implode(' ', self::wordsOf($text));
    }

    /**
     * The words of the text as they are compared.
     *
     * @param  string  $text
     * @return list<string>
     */
    public static function wordsOf(string $text): array
    {
        $lowered = mb_strtolower(Str::ascii($text));

        preg_match_all(self::WORD, $lowered, $words);

        return $words[0];
    }
}
