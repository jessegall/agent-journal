<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\ActorReference;
use Domain\Tasks\Commands\AttachTaskStartWait\AttachTaskStartWaitCommand;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Dtos\TaskWaitLink;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskStartWait;

/**
 * Agents' waits to start a task: one is kept when an agent's start is refused on unfinished prerequisites, and read
 * again under the graph lock until the task can start, is started or ends.
 */
final readonly class TaskStartWaitService
{
    public function __construct(private TaskGraphLock $lock, private TaskWaitRepository $waits) {}

    /**
     * Keeps the wait of an agent whose start was refused, once that start rolled back: the task is read again under
     * the lock, and a wait is kept only while it is still unstarted and still waits; it replaces the agent's older one.
     * Gives back the step that puts the kept wait on the agent's stacks, or none when no wait was kept.
     */
    public function remember(string $taskId, ActorReference $agent): AttachTaskStartWaitCommand|null
    {
        $task = $this->lock->lockForStart(Task::findForId($taskId));
        $unmet = $this->unmetOf($task);

        if (! $this->isWaitingToStart($task) || $unmet === []) {
            return null;
        }

        foreach (TaskStartWait::query()->openFor($task->id)->lockForUpdate()->get() as $older) {
            $older->endWith(TaskStartWaitEnd::Superseded);
        }

        $wait = TaskStartWait::create($task, $agent, $unmet);

        return new AttachTaskStartWaitCommand($wait->id, $task->id, $task->number, $agent, $unmet);
    }

    /**
     * Reads the wait's task again under the lock: a started or ended task ends the wait, any other is reviewed with
     * the prerequisites it still waits on.
     */
    public function review(TaskStartWait $wait): void
    {
        $task = $this->lock->lockForStart(Task::findForId($wait->task_id));

        match (true) {
            $task->status === TaskStatus::Started => $wait->endWith(TaskStartWaitEnd::Started),
            $task->status->hasEnded() => $wait->endWith(TaskStartWaitEnd::TaskEnded),
            default => $wait->review($this->unmetOf($task)),
        };
    }

    private function isWaitingToStart(Task $task): bool
    {
        return $task->status !== TaskStatus::Started && ! $task->status->hasEnded();
    }

    /**
     * @return list<string>
     */
    private function unmetOf(Task $task): array
    {
        $waits = array_filter($this->waits->waitsOf($task->id)->waitsFor, fn (TaskWaitLink $link) => ! $link->isSatisfied);

        $taskIds = array_map(
            fn (TaskWaitLink $link) => $link->taskId,
            $waits,
        );

        return array_values($taskIds);
    }
}
