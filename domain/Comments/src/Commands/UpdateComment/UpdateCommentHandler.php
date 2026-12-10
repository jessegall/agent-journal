<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\UpdateComment;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;

#[Handles(UpdateCommentCommand::class)]
final readonly class UpdateCommentHandler extends CommandHandler
{
    /**
     * Updates the comment with the new values.
     */
    public function handle(Comment $comment, UpdateCommentData $data): Comment
    {
        $comment->updateWith($data);

        return $comment;
    }
}
