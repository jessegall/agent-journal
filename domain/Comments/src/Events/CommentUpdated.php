<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * A comment changed.
 */
final readonly class CommentUpdated implements CommentEvent
{
    public function __construct(public string $commentId, public int $number) {}
}
