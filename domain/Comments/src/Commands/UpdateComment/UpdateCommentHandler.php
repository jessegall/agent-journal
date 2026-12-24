<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\UpdateComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentAccess;

#[Handles(UpdateCommentCommand::class)]
final readonly class UpdateCommentHandler extends CommandHandler
{
    public function __construct(private CommentAccess $access) {}

    /**
     * Updates the comment with the new values; refused for a move to a record the actor may not see.
     */
    public function handle(Comment $comment, UpdateCommentData $data, Actor $actor): Comment
    {
        if (is_string($data->record)) {
            $this->access->assertVisible($actor, $data->record);
        }

        $comment->updateWith($data);

        return $comment;
    }
}
