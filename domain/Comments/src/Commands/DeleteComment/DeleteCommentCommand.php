<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteComment;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;

/**
 * Deletes a comment.
 */
final readonly class DeleteCommentCommand extends CommentCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Comment::class)]
        public string $commentId,
    ) {}
}
