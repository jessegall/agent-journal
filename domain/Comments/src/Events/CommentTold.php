<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * An agent was notified of a comment.
 */
final readonly class CommentTold implements CommentEvent
{
    /**
     * @param  string  $commentId
     * @param  int  $number
     * @param  string  $record  what the comment is on
     * @param  string  $actorId  the agent that was notified
     * @param  string  $writerActorId  who wrote the comment
     */
    public function __construct(
        public string $commentId,
        public int $number,
        public string $record,
        public string $actorId,
        public string $writerActorId,
    ) {}
}
