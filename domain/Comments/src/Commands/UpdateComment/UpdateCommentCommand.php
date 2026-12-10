<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\UpdateComment;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;

/**
 * Changes a comment.
 */
final readonly class UpdateCommentCommand extends CommentCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Comment::class)]
        public string $commentId,
        public UpdateCommentData $data,
    ) {}
}
