<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * An agent read a comment.
 */
final readonly class CommentRead implements CommentEvent
{
    public function __construct(
        public string $commentId,
        public int $number,
        public string $record,
        public string $actorId,
    ) {}
}
