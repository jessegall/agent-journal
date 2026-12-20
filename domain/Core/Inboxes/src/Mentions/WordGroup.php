<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

/**
 * Words side by side in one sentence of a text.
 */
final readonly class WordGroup
{
    /**
     * @param  Sentence  $sentence
     * @param  int  $start  the place of the first word in the sentence
     * @param  int  $length  how many words it holds
     */
    public function __construct(public Sentence $sentence, private int $start, public int $length) {}

    /**
     * The words, as they are compared.
     */
    public function text(): string
    {
        $words = array_slice($this->sentence->words, $this->start, $this->length);

        return implode(' ', $words);
    }

    /**
     * Whether one of the words stands right before the group.
     *
     * @param  list<string>  $words
     * @return bool
     */
    public function follows(array $words): bool
    {
        return $this->sentence->hasOneAt($this->start - 1, $words);
    }

    /**
     * Whether one of the words stands right before or right after the group.
     *
     * @param  list<string>  $words
     * @return bool
     */
    public function isBeside(array $words): bool
    {
        return $this->follows($words) || $this->sentence->hasOneAt($this->start + $this->length, $words);
    }

    /**
     * Whether the group is exactly what stands between two quotation marks.
     */
    public function isQuoted(): bool
    {
        return $this->sentence->isQuotation($this->start, $this->length);
    }

    /**
     * Whether the two groups share a word.
     */
    public function overlaps(self $other): bool
    {
        return $this->sentence === $other->sentence
            && $this->start < $other->start + $other->length
            && $other->start < $this->start + $this->length;
    }
}
