<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Models\Comment;

/**
 * Tells the agents that work on a record of a new comment on it.
 */
final readonly class TellAgentsOfComment
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Tells them of the comments on the record they do not know of yet.
     */
    public function handle(CommentCreated $created): void
    {
        foreach (Comment::query()->whereKey($created->commentId)->option() as $comment) {
            $this->commands->dispatch(new TellAgentsOfCommentsCommand($comment->record));
        }
    }
}
