<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A comment changed.
 */
readonly class CommentUpdated implements CommentEvent
{
    /**
     * @param  string  $commentId
     * @param  int  $number
     * @param  string  $record  what the comment is on now
     * @param  Option<string>  $parentCommentId  the comment it answers; none for one that answers no other
     * @param  Option<string>  $previousRecord  what it was on before; none for one that was not moved
     */
    public function __construct(
        public string $commentId,
        public int $number,
        public string $record,
        public Option $parentCommentId = new None(),
        public Option $previousRecord = new None(),
    ) {}
}
