<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * A comment was deleted.
 */
final readonly class CommentDeleted implements CommentEvent
{
    public function __construct(public string $commentId, public int $number) {}
}
