<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\SkipTaskDependency;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Support\TaskGraphLock;
use PhpOption\Option;

final readonly class SkipTaskDependencyHandler extends TaskCommandHandler
{
    public function __construct(private TaskGraphLock $lock) {}

    /**
     * Skips an unresolved wait of a task that has not ended, with the actor and reason kept in its history.
     *
     * @throws TaskDependencyRefused
     */
    public function handle(SkipTaskDependencyCommand $command): void
    {
        [$dependent, $prerequisite] = $this->lock->lock($command->dependentTaskId, $command->prerequisiteTaskId);

        if ($dependent->status->hasEnded()) {
            throw TaskDependencyRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        $wait = $this->unskippedWait($dependent, $command->prerequisiteTaskId, Option::fromValue($prerequisite));
        $actor = $command->actor();
        $wait->skipWait($actor, $command->reason);
        $wait->createTaskDependencyHistory(TaskDependencyChange::Skipped, $actor, $command->reason, null);
    }

    /**
     * @param  Option<Task>  $prerequisite
     *
     * @throws TaskDependencyRefused when the task waits on nothing there, or its wait is already skipped
     */
    private function unskippedWait(Task $dependent, string $prerequisiteTaskId, Option $prerequisite): TaskDependency
    {
        $found = $dependent->waitOn($prerequisiteTaskId);
        $unskipped = $found->filterNot(static fn (TaskDependency $open) => $open->isSkipped());

        if ($unskipped->isEmpty()) {
            throw $this->refusal($found, $dependent, $prerequisite);
        }

        return $unskipped->get();
    }

    /**
     * @param  Option<TaskDependency>  $wait
     * @param  Option<Task>  $prerequisite
     */
    private function refusal(Option $wait, Task $dependent, Option $prerequisite): TaskDependencyRefused
    {
        if ($wait->isEmpty()) {
            return TaskDependencyRefused::noWait($dependent->number, $prerequisite);
        }

        return TaskDependencyRefused::alreadySkipped($dependent->number, $prerequisite);
    }
}
