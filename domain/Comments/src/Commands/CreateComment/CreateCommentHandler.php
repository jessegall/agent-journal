<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Comments\Jobs\TellAgentsOfComment;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentAccess;
use Generator;

/**
 * Creates a comment and notifies the agents who work on its record.
 */
#[Handles(CreateCommentCommand::class)]
final readonly class CreateCommentHandler extends CommandHandler
{
    public function __construct(private CommentAccess $access, private UserActorType $users) {}

    /**
     * Creates the comment for the actor with the next number, answering the comment it replies to, if any.
     *
     * @param  CreateCommentCommand  $command
     * @param  Actor  $actor
     * @param  Option<Comment>  $parentComment
     * @return Generator<int, TellAgentsOfComment, mixed, Comment>
     */
    public function handle(
        CreateCommentCommand $command,
        Actor $actor,
        Option $parentComment = new None(),
    ): Generator
    {
        $comment = Comment::create($actor, $this->access, $parentComment, $command->data);

        if ($this->users->includes($actor)) {
            $this->reopenTalk($parentComment);
        }

        yield new TellAgentsOfComment($comment->id);

        return $comment;
    }

    /**
     * Opens the talk the comment stands in again, once it was dealt with.
     *
     * @param  Option<Comment>  $comment
     */
    private function reopenTalk(Option $comment = new None()): void
    {
        foreach ($comment as $answered) {
            $start = $answered->parentComment()->option()->getOrElse($answered);

            if ($start->is_resolved) {
                $start->reopen();
            }
        }
    }
}
