<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

/**
 * One sentence of a text as plain words, with the places of what stands between quotation marks.
 */
final readonly class Sentence
{
    /**
     * @param  list<string>  $words
     * @param  array<int, int>  $quotations  how many words are quoted, by the place of the first
     */
    private function __construct(public array $words, private array $quotations) {}

    /**
     * The sentence as it was written.
     */
    public static function fromWritten(string $sentence): self
    {
        $words = [];
        $quotations = [];

        foreach (self::segmentsOf($sentence) as $position => $segment) {
            $segmentWords = PlainText::wordsOf($segment);

            if ($position % 2 === 1 && $segmentWords !== []) {
                $quotations[count($words)] = count($segmentWords);
            }

            array_push($words, ...$segmentWords);
        }

        return new self($words, $quotations);
    }

    /**
     * The sentence cut at its quotation marks, so each second segment stood between two of them.
     *
     * @param  string  $sentence
     * @return list<string>
     */
    private static function segmentsOf(string $sentence): array
    {
        return preg_split('~["“”„«»`]~u', $sentence) ?: [$sentence];
    }

    /**
     * Every group of this many words side by side.
     *
     * @param  int  $length
     * @return list<WordGroup>
     */
    public function groupsOf(int $length): array
    {
        $groups = [];

        for ($start = 0; $start + $length <= count($this->words); $start++) {
            $groups[] = new WordGroup($this, $start, $length);
        }

        return $groups;
    }

    /**
     * Whether the word at the place is one of the words, or more than one of them, such as documents.
     *
     * @param  int  $position
     * @param  list<string>  $words
     * @return bool
     */
    public function hasOneAt(int $position, array $words): bool
    {
        $written = $this->words[$position] ?? null;

        return array_any($words, static fn (string $word): bool => $written === $word || $written === "{$word}s");
    }

    /**
     * Whether a name can stand in it: one with one of the words beside it, one in quotes, or one long enough to be
     * recognised by itself.
     *
     * @param  list<string>  $words  what users call such a record, such as document and doc
     * @return bool
     */
    public function canHoldName(array $words): bool
    {
        if ($this->quotations !== [] || strlen(implode(' ', $this->words)) >= PlainName::LETTER_MINIMUM) {
            return true;
        }

        return array_any(array_keys($this->words), $this->hasOneAt(?, $words));
    }

    /**
     * Whether exactly these words stand between two quotation marks.
     */
    public function isQuotation(int $start, int $length): bool
    {
        return array_key_exists($start, $this->quotations) && $this->quotations[$start] === $length;
    }
}
