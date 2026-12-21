<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Tasks\Models\Task;

/**
 * Links a new task to the inbox its writer works in.
 */
final readonly class LinkTaskToInbox implements Job
{
    public function __construct(public string $taskId) {}

    /**
     * Links the task; nothing for a writer that works in no inbox.
     */
    public function handle(CurrentInbox $currentInbox, CommandBus $commands): void
    {
        foreach ($currentInbox->id() as $inboxId) {
            $task = RecordReference::to(Task::class, $this->taskId);
            $inbox = RecordReference::to(Inbox::class, $inboxId);

            $commands->dispatch(new CreateLinkCommand($task->toText(), $inbox->toText()));
        }
    }
}
