<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\ActorChatMomentEvent;
use App\Engine\Records\RecordReference;
use Domain\Comments\Models\Comment;
use Override;

/**
 * An agent was told of a comment.
 */
final readonly class CommentTold implements ActorChatMomentEvent, CommentEvent
{
    public function __construct(
        public string $commentId,
        public int $number,
        public string $actorId,
        public string $writerActorId,
    ) {}

    #[Override]
    public function shownRecord(): Option
    {
        return new Some(RecordReference::to(Comment::class, $this->commentId));
    }
}
