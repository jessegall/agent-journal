<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ResolveComment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Models\Comment;

#[Handles(ResolveCommentCommand::class)]
final readonly class ResolveCommentHandler extends CommandHandler
{
    /**
     * Marks the comment as dealt with.
     */
    public function handle(Comment $comment): Comment
    {
        $comment->resolve();

        return $comment;
    }
}
