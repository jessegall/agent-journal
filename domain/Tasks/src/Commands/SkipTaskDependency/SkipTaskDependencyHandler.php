<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\SkipTaskDependency;

use App\Actors\ActorReference;
use App\Bus\Contracts\AdvisoryLock;
use Domain\Tasks\Commands\Support\LocksTaskGraph;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use PhpOption\Option;

/**
 * @deprecated
 */
final readonly class SkipTaskDependencyHandler extends TaskCommandHandler
{
    use LocksTaskGraph;

    public function __construct(private AdvisoryLock $advisoryLock) {}

    /**
     * Skips an unresolved wait of a task that has not ended, with the actor and reason kept in its history.
     *
     * @throws TaskDependencyRefused
     */
    public function handle(SkipTaskDependencyCommand $command): void
    {
        $prerequisiteTaskId = $command->prerequisiteTaskId;

        [$dependent, $prerequisite] = $this->lockTaskPair($command->dependentTaskId, $prerequisiteTaskId);

        if ($dependent->status->hasEnded()) {
            throw TaskDependencyRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        $wait = $this->unskippedWait($dependent, $prerequisiteTaskId, Option::fromValue($prerequisite));

        $actor = $command->actor();
        $reason = $command->reason;

        $this->recordSkip($wait, $actor, $reason);
    }

    private function recordSkip(TaskDependency $wait, ActorReference $actor, string $reason): void
    {
        $wait->skipWait($actor, $reason);
        $wait->createTaskDependencyHistory(TaskDependencyChange::Skipped, $actor, $reason);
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
        $number = $dependent->number;

        if ($wait->isEmpty()) {
            return TaskDependencyRefused::noWait($number, $prerequisite);
        }

        return TaskDependencyRefused::alreadySkipped($number, $prerequisite);
    }
}
