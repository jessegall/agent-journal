<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A comment on a record with whether it is resolved and its answers.
 */
final class CommentThreadData extends JournalData
{
    /**
     * @param  string  $comment
     * @param  string  $from
     * @param  string  $at
     * @param  Option<string>  $quote
     * @param  string  $text
     * @param  bool  $isResolved
     * @param  list<CommentReplyData>  $answers
     */
    public function __construct(
        public readonly string $comment,
        public readonly string $from,
        public readonly string $at,
        public readonly Option $quote,
        public readonly string $text,
        public readonly bool $isResolved,
        #[DataCollectionOf(CommentReplyData::class)]
        public readonly array $answers,
    ) {}
}
