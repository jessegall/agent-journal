<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Engine\Options\None;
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
    /**
     * @param  string  $commentId
     * @param  int  $number
     * @param  Option<string>  $parentCommentId  the comment it answers; none for one that answers no other
     */
    public function __construct(
        public string $commentId,
        public int $number,
        public Option $parentCommentId = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownRecord(): Option
    {
        return $this->parentCommentId->map(
            fn (): RecordReference => RecordReference::to(Comment::class, $this->commentId),
        );
    }
}
