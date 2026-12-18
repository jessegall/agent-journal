<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\UpdateComment;

use App\Engine\Bus\Attributes\Target;
use Domain\Comments\Commands\CommentCommand;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;

/**
 * Changes a comment.
 *
 * @extends CommentCommand<CommentResource>
 */
final readonly class UpdateCommentCommand extends CommentCommand
{
    public function __construct(
        #[Target(Comment::class)]
        public string $commentId,
        public UpdateCommentData $data,
    ) {}
}
