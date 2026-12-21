<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\CommentsDomain;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Models\Task;

/**
 * Tells an agent that begins to work on a task of the comments that were on it already.
 */
#[RequiresOptionalDomain(CommentsDomain::class)]
final readonly class TellWorkerOfComments
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Its first line in the log makes it one of those that work on the task.
     */
    public function handle(TaskLogCreated $created): void
    {
        $record = RecordReference::to(Task::class, $created->taskId);

        $this->commands->dispatch(new TellAgentsOfCommentsCommand($record->toText()));
    }
}
