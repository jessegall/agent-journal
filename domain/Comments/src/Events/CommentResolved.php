<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A comment was marked as dealt with.
 */
final readonly class CommentResolved extends CommentUpdated
{
    /**
     * @param  string  $commentId
     * @param  int  $number
     * @param  string  $record
     * @param  Option<string>  $parentCommentId
     * @param  list<string>  $waitingActorIds
     */
    public function __construct(
        string $commentId,
        int $number,
        string $record,
        Option $parentCommentId = new None(),
        public array $waitingActorIds = [],
    ) {
        parent::__construct($commentId, $number, $record, $parentCommentId);
    }
}
