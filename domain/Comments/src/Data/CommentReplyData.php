<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One comment as an overview shows it: what it says and about which words, who wrote it and when.
 */
final class CommentReplyData extends JournalData
{
    /**
     * @param  string  $comment
     * @param  string  $from
     * @param  string  $at
     * @param  Option<string>  $quote
     * @param  string  $text
     */
    public function __construct(
        public readonly string $comment,
        public readonly string $from,
        public readonly string $at,
        public readonly Option $quote,
        public readonly string $text,
    ) {}
}
