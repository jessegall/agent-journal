<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The words of a text a user reads, split once, for a rule that compares them with lists of words.
 */
final readonly class TextWords
{
    /**
     * The end of a sentence or of a part of one, which stands among the words as a word of its own.
     */
    public const string END = '.';

    private const string SPACE = ' ';

    /**
     * What stands between two words, and what each mark becomes.
     */
    private const array MARKS = [
        '.' => ' . ',
        '·' => ' . ',
        '|' => ' . ',
        '?' => ' . ',
        ',' => self::SPACE,
        ';' => self::SPACE,
        '…' => self::SPACE,
        '“' => self::SPACE,
        '”' => self::SPACE,
        '"' => self::SPACE,
        '(' => self::SPACE,
        ')' => self::SPACE,
        "\n" => self::SPACE,
    ];

    /**
     * @param  list<string>  $words  each word as it is written, a value filled in with its colon in front
     */
    private function __construct(public array $words) {}

    /**
     * @param  string  $text
     * @return self
     */
    public static function of(string $text): self
    {
        $spaced = strtr($text, self::MARKS);
        $bare = array_map(static fn (string $word): string => rtrim($word, ':'), explode(self::SPACE, $spaced));
        $words = array_filter($bare, static fn (string $word): bool => $word !== '');

        return new self(array_values($words));
    }

    /**
     * Whether one of the given words stands in the text, also with a capital in front.
     *
     * @param  list<string>  $words
     * @return bool
     */
    public function holdsWord(array $words): bool
    {
        $written = [...$this->words, ...array_map(lcfirst(...), $this->words)];

        return array_intersect($written, $words) !== [];
    }

    /**
     * Whether the words of a phrase stand in the text in a row, in capitals or not.
     *
     * @param  list<string>  $phrase
     * @return bool
     */
    public function holdsPhrase(array $phrase): bool
    {
        $words = [...array_map(mb_strtolower(...), $this->words), self::END];
        $starts = array_keys($words, $phrase[0], true);

        return array_any(
            $starts,
            static fn (int $start): bool => array_slice($words, $start, count($phrase)) === $phrase,
        );
    }

    /**
     * How many words the text has, the values filled in and the ends of sentences not counted.
     */
    public function count(): int
    {
        $isCounted = static fn (string $word): bool => $word !== self::END && ! str_starts_with($word, ':');

        return count(array_filter($this->words, $isCounted));
    }
}
