<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A comment was deleted.
 */
final readonly class CommentDeleted implements CommentEvent
{
    /**
     * @param  string  $commentId
     * @param  int  $number
     * @param  string  $record  what the comment is on
     * @param  Option<string>  $parentCommentId  the comment it answers; none for one that answers no other
     * @param  list<string>  $waitingActorIds
     */
    public function __construct(
        public string $commentId,
        public int $number,
        public string $record,
        public Option $parentCommentId = new None(),
        public array $waitingActorIds = [],
    ) {}
}
