<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\MomentEvent;
use App\Engine\Records\RecordReference;
use Domain\Comments\Models\Comment;
use Override;

/**
 * A comment was created; the answer to another shows in the conversation it was given in.
 */
final readonly class CommentCreated implements CommentEvent, MomentEvent
{
    public function __construct(public string $commentId, public int $number, public bool $isAnswer) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownRecord(): Option
    {
        return Option::when($this->isAnswer, fn () => RecordReference::to(Comment::class, $this->commentId));
    }
}
