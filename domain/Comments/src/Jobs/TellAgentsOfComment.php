<?php

declare(strict_types=1);

namespace Domain\Comments\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\Models\Comment;

/**
 * Notifies the agents that work on a record once a comment is written on it, also of earlier ones they were not
 * notified of.
 */
final readonly class TellAgentsOfComment implements Job
{
    public function __construct(public string $commentId) {}

    /**
     * Notifies them of the comments on the record they were not notified of yet.
     */
    public function handle(CommandBus $commands): void
    {
        foreach (Comment::findById($this->commentId) as $comment) {
            $commands->dispatch(new TellAgentsOfCommentsCommand([$comment->record]));
        }
    }
}
