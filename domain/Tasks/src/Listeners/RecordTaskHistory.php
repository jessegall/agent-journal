<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Bind;
use Domain\Tasks\Contracts\TaskStateEvent;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskHistoryEntry;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * Appends each committed task change to the task's history in the change's own transaction, under the id its fact
 * names: the run it belongs to, the actor, the state left and entered, and the exact note or reason as the task row
 * holds it now, so a later run's change never rewrites it.
 */
#[InCommandTransaction]
final readonly class RecordTaskHistory implements Listener
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    public function handle(TaskStateEvent $event): void
    {
        $task = $this->task->resolve();
        $actor = $event instanceof TaskStarted ? $event->actor : $this->actors->actor();

        $currentRun = $task->currentRun()->getOrElse(null);

        TaskHistoryEntry::create(
            $event->historyEntryId,
            $task,
            $currentRun,
            $actor,
            $event->previousStatus,
            $task->stateText,
        );
    }
}
