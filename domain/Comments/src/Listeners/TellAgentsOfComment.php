<?php

declare(strict_types=1);

namespace Domain\Comments\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Models\Comment;

/**
 * Notifies the agents that work on a record once a comment is written on it, also of earlier ones they were not
 * notified of.
 */
final readonly class TellAgentsOfComment
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Notifies them of the comments on the record they were not notified of yet.
     */
    public function handle(CommentCreated $created): void
    {
        foreach (Comment::findById($created->commentId) as $comment) {
            $this->commands->dispatch(new TellAgentsOfCommentsCommand($comment->record));
        }
    }
}
