<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

/**
 * The name of a record in plain words, compared with words somebody wrote.
 */
final readonly class PlainName
{
    /**
     * From this many letters on, one may be wrong, missing or extra.
     */
    private const int LETTERS_FOR_MISTAKE = 5;

    /**
     * The fewest letters of a name that is recognised with nothing beside it; the words for one that short miss none.
     */
    public const int LETTER_MINIMUM = 8;

    private string $text;

    /**
     * @var list<string>
     */
    private array $words;

    public function __construct(string $name)
    {
        $this->words = PlainText::wordsOf($name);
        $this->text = implode(' ', $this->words);
    }

    /**
     * How many words the name has.
     */
    public function length(): int
    {
        return count($this->words);
    }

    /**
     * How many words somebody may have written for it: its own number, one less or one more. A name without any plain
     * words has none.
     *
     * @return list<int>
     */
    public function groupLengths(): array
    {
        if ($this->words === []) {
            return [];
        }

        return array_values(array_filter([$this->length(), $this->length() - 1, $this->length() + 1]));
    }

    /**
     * Whether the name is recognised with nothing beside it: one word, or a few letters, would match everywhere.
     */
    public function standsAlone(): bool
    {
        return $this->length() > 1 && strlen($this->text) >= self::LETTER_MINIMUM;
    }

    /**
     * Whether the written words can be that close to the name at all, by their lengths alone.
     */
    public function canBeCloseTo(string $written, int $percent): bool
    {
        $lengths = [strlen($written), strlen($this->text)];
        $difference = max($lengths) - min($lengths);

        return $difference <= 1 || 100 * $difference <= (100 - $percent) * max($lengths);
    }

    /**
     * How much of the written words and the name is the same, in percent; nothing when their numbers differ.
     */
    public function closenessOf(string $written): int
    {
        if (self::numbersIn($written) !== self::numbersIn($this->text)) {
            return 0;
        }

        $longest = max(strlen($written), strlen($this->text));

        return (int) floor(100 * (1 - levenshtein($written, $this->text) / $longest));
    }

    /**
     * Whether the written words are close enough to the name: the percent of it, or one wrong letter in a name that is
     * long enough for one.
     */
    public function isCloseTo(string $written, int $percent): bool
    {
        $closeness = $this->closenessOf($written);

        if ($closeness >= $percent) {
            return true;
        }

        return $closeness > 0
            && $percent < 100
            && strlen($this->text) >= self::LETTERS_FOR_MISTAKE
            && levenshtein($written, $this->text) === 1;
    }

    /**
     * The words of the text with a digit in them, which are always the same or another name.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function numbersIn(string $text): array
    {
        preg_match_all('~\S*\d\S*~', $text, $found);

        return $found[0];
    }
}
