<?php

declare(strict_types=1);

namespace Domain\Comments\Dtos\Support;

use Domain\Comments\Support\Text\Dtos\TextRange;
use PhpOption\Option;

/**
 * What a comment is about: the whole record, or one range in a version of its text.
 *
 * @deprecated
 */
final readonly class CommentPosition
{
    private function __construct(public TextRange|null $range = null) {}

    public static function wholeRecord(): self
    {
        return new self();
    }

    public static function inText(TextRange $range): self
    {
        return new self($range);
    }

    /**
     * The range in the text, none for a comment about the whole record.
     *
     * @return Option<TextRange>
     */
    public function textRange(): Option
    {
        return Option::fromValue($this->range);
    }

    /**
     * The values that set this place apart from any other, for a submission's digest.
     *
     * @return list<int|string|null>
     */
    public function digestFields(): array
    {
        if ($this->range === null) {
            return ['record'];
        }

        return [
            'text',
            $this->range->version,
            $this->range->type->value,
            $this->range->sectionNumber,
            $this->range->firstLine,
            $this->range->lastLine,
            $this->range->quote,
            $this->range->startOffset,
            $this->range->endOffset,
        ];
    }
}
