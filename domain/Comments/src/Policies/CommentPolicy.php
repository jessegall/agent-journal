<?php

declare(strict_types=1);

namespace Domain\Comments\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Comments\Models\Comment;

/**
 * A comment is for who may see the record it is on, and for who wrote it.
 */
final readonly class CommentPolicy
{
    /**
     * Whether the actor may write comments at all; who may write one on a record is decided with that record.
     */
    public function create(): bool
    {
        return true;
    }

    /**
     * Whether the actor may read the comment.
     */
    public function view(Actor $actor, Comment $comment): bool
    {
        return Comment::query()->whereKey($comment->id)->visibleTo($actor)->exists();
    }

    /**
     * Whether the actor may change the comment, resolve it or open it again.
     */
    public function update(Actor $actor, Comment $comment): bool
    {
        return $this->view($actor, $comment);
    }

    /**
     * Whether the actor may delete the comment.
     */
    public function delete(Actor $actor, Comment $comment): bool
    {
        return $this->view($actor, $comment);
    }
}
