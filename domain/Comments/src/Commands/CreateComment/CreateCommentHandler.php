<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Models\Comment;
use PhpOption\Option;

#[Handles(CreateCommentCommand::class)]
final readonly class CreateCommentHandler extends CommandHandler
{
    /**
     * Creates the comment for the actor with the next number, answering the comment it replies to, if any.
     *
     * @param  Actor  $actor
     * @param  Option<Comment>  $repliesToComment
     * @param  CreateCommentData  $data
     * @return Comment
     */
    public function handle(Actor $actor, Option $repliesToComment, CreateCommentData $data): Comment
    {
        return Comment::create($actor, $repliesToComment, $data);
    }
}
