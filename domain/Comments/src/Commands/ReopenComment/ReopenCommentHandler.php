<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ReopenComment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Models\Comment;

#[Handles(ReopenCommentCommand::class)]
final readonly class ReopenCommentHandler extends CommandHandler
{
    /**
     * Marks the comment as not dealt with.
     */
    public function handle(Comment $comment): Comment
    {
        $comment->reopen();

        return $comment;
    }
}
