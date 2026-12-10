<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

/**
 * A comment was created.
 */
final readonly class CommentCreated implements CommentEvent
{
    public function __construct(public string $commentId, public int $number) {}
}
