<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RecordTaskStartWait;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Contracts\TaskDependencyRepository;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskStartWait;
use Domain\Tasks\Support\TaskGraphLock;

/**
 * Keeps the wait of an agent whose start was refused, once that start rolled back: the task is read again under the
 * graph lock, and a wait is kept only while it is still unstarted and still waits; it replaces the agent's older one.
 */
final readonly class RecordTaskStartWaitHandler extends TaskCommandHandler
{
    public function __construct(

        private TaskGraphLock $lock,
        private TaskDependencyRepository $waits,

    ) {}

    public function handle(RecordTaskStartWaitCommand $command, Task $task): void
    {
        $task = $this->lock->lockForStart($task);
        $unmet = $this->waits->waitsOf($task->id)->unmetTaskIds();

        if ($task->status === TaskStatus::Started || $task->status->hasEnded() || $unmet === []) {
            return;
        }

        foreach ($task->openStartWaits()->get() as $older) {
            $older->endWith(TaskStartWaitEnd::Superseded);
        }

        TaskStartWait::create($task, $command->actor(), $unmet);
    }
}
