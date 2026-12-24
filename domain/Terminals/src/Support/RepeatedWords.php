<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

/**
 * Whether a text only says again what earlier texts said, also in another order or with other small words. It compares
 * names, numbers and longer words, in any language that puts spaces between them, and never judges a short text.
 */
final readonly class RepeatedWords
{
    /**
     * The share of its words that stood in the earlier texts from which a text counts as a repeat. On 287 closing texts
     * of real turns, those above it repeated and most of those far below it brought news.
     */
    private const float SHARE_LIMIT = 0.7;

    /**
     * The fewest words that count a text needs to be judged.
     */
    private const int FEWEST_WORDS = 12;

    /**
     * The shortest word that counts; a shorter one counts only with a digit in it.
     */
    private const int SHORTEST_WORD_LENGTH = 4;

    /**
     * Whether the text repeats the earlier ones.
     *
     * @param  string  $text
     * @param  list<string>  $earlierTexts
     * @return bool
     */
    public static function areIn(string $text, array $earlierTexts): bool
    {
        $words = self::wordsOf($text);

        if (count($words) < self::FEWEST_WORDS) {
            return false;
        }

        $known = array_intersect_key($words, self::wordsOf(implode("\n", $earlierTexts)));

        return count($known) / count($words) >= self::SHARE_LIMIT;
    }

    /**
     * The words of the text that count, each once, as keys.
     *
     * @param  string  $text
     * @return array<string, true>
     */
    private static function wordsOf(string $text): array
    {
        $withoutAddresses = (string) preg_replace('~https?://\S+~u', ' ', $text);

        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($withoutAddresses), $found);

        $counting = array_filter(
            $found[0],
            static fn (string $word): bool => mb_strlen($word) >= self::SHORTEST_WORD_LENGTH
                || preg_match('/\p{N}/u', $word) === 1,
        );

        return array_fill_keys(array_map(strval(...), $counting), true);
    }
}
