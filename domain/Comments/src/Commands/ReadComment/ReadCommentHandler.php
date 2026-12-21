<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\ReadComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Models\Comment;

#[Handles(ReadCommentCommand::class)]
final readonly class ReadCommentHandler extends CommandHandler
{
    /**
     * Keeps when the agent first read the comment.
     */
    public function handle(Comment $comment, Actor $actor): void
    {
        $comment->markReadBy($actor);
    }
}
