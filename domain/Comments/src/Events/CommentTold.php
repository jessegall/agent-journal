<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * An agent was told of a comment.
 */
final readonly class CommentTold implements CommentEvent
{
    public function __construct(public string $commentId, public int $number, public string $actorId) {}
}
