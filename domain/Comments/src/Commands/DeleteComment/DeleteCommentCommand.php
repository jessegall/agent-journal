<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteComment;

use App\Engine\Bus\Attributes\Target;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Models\Comment;

/**
 * Deletes a comment.
 *
 * @extends CommentCommand<null>
 */
final readonly class DeleteCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
    ) {}
}
