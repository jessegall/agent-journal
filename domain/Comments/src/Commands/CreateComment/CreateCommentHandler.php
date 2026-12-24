<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Comments\Jobs\TellAgentsOfComment;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\MessageAccess;
use Generator;

/**
 * Creates a comment and notifies the agents who work on its record.
 */
#[Handles(CreateCommentCommand::class)]
final readonly class CreateCommentHandler extends CommandHandler
{
    public function __construct(private MessageAccess $messages) {}

    /**
     * Creates the comment for the actor with the next number, answering the comment it replies to, if any.
     *
     * @param  CreateCommentCommand  $command
     * @param  Actor  $actor
     * @param  Option<Comment>  $parentComment
     * @return Generator<int, TellAgentsOfComment, mixed, Comment>
     */
    public function handle(CreateCommentCommand $command, Actor $actor, Option $parentComment): Generator
    {
        $this->messages->assertFor($actor, $command->data);

        $comment = Comment::create($actor, $parentComment, $command->data);

        yield new TellAgentsOfComment($comment->id);

        return $comment;
    }
}
