<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteComment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Models\Comment;

#[Handles(DeleteCommentCommand::class)]
final readonly class DeleteCommentHandler extends CommandHandler
{
    /**
     * Deletes the comment.
     */
    public function handle(Comment $comment): void
    {
        $comment->delete();
    }
}
