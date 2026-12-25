<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\Option;

/**
 * Finds typed words in a text: each has to be the start of a word there, whatever its capitals.
 */
final readonly class WordStartMatcher
{
    /**
     * How many characters of the text show before the first word that is found.
     */
    private const int EXCERPT_BEFORE = 40;

    /**
     * How many characters of the text show in all.
     */
    private const int EXCERPT_LENGTH = 200;

    /**
     * @param  list<string>  $patterns  one for each word, as a regular expression
     */
    private function __construct(private array $patterns) {}

    /**
     * The matcher of the words as somebody typed them.
     */
    public static function of(string $words): self
    {
        preg_match_all('/[\p{L}\p{N}_.-]+/u', $words, $found);

        return new self(array_map(self::patternOf(...), $found[0]));
    }

    /**
     * Whether the text holds every word; never without a word to find.
     */
    public function matches(string $text): bool
    {
        if ($this->patterns === []) {
            return false;
        }

        return array_all($this->patterns, static fn (string $pattern): bool => preg_match($pattern, $text) === 1);
    }

    /**
     * The piece of the text around the first word that is found; none for a blank text.
     *
     * @param  string  $text
     * @return Option<string>
     */
    public function excerptIn(string $text): Option
    {
        return Option::fromValue($text)->map($this->excerptOf(...));
    }

    /**
     * The piece of the text around the first word that is found; its start when it holds none.
     */
    public function excerptOf(string $text): string
    {
        $start = $this->excerptStartIn($text);
        $excerpt = mb_substr($text, $start, self::EXCERPT_LENGTH);

        if ($start === 0) {
            return $excerpt;
        }

        return "… {$excerpt}";
    }

    /**
     * Where the piece around the first word starts, at the start of a word; 0 for the start of the text.
     */
    private function excerptStartIn(string $text): int
    {
        $from = $this->firstPositionIn($text) - self::EXCERPT_BEFORE;

        if ($from <= 0) {
            return 0;
        }

        return (int) mb_strpos($text, ' ', $from) + 1;
    }

    /**
     * Where the first of the words stands in the text, in characters; 0 when none does.
     */
    private function firstPositionIn(string $text): int
    {
        $positions = [];

        foreach ($this->patterns as $pattern) {
            if (preg_match($pattern, $text, $found, PREG_OFFSET_CAPTURE) === 1) {
                $positions[] = mb_strlen(substr($text, 0, $found[0][1]));
            }
        }

        if ($positions === []) {
            return 0;
        }

        return min($positions);
    }

    /**
     * What finds the word at the start of a word.
     */
    private static function patternOf(string $word): string
    {
        return '/(?<![\p{L}\p{N}])'.preg_quote($word, '/').'/iu';
    }
}
