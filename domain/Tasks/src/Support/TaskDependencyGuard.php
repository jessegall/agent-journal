<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Agents\Enums\AccessType;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskDependencyResolver;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * The rules every change of a wait follows, whether one wait changes or several at once, and the walk that refuses a
 * wait that would close a cycle; run under the graph lock, so no other change moves the graph meanwhile.
 */
final readonly class TaskDependencyGuard
{
    public const int MOST_TASKS_WALKED = 5000;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskDependencyResolver $dependency,

        // ----------[ Dependencies ]----------

        private Gate $gate,

    ) {}

    /**
     * Whether the current actor may change the waits of this task: it may edit it and the task has not ended.
     */
    public function canChange(Task $task): bool
    {
        $canEdit = $this->gate->allows(AccessType::Edit->ability(), $task);

        return $canEdit && ! $task->status->hasEnded();
    }

    /**
     * A wait may be added only between two tasks, to a dependent that has neither ended nor started, once.
     *
     * @throws TaskMissing
     * @throws TaskDependencyRefused
     */
    public function assertCanAdd(Task $dependent, Task|null $prerequisite, string $prerequisiteId): Task
    {
        if ($prerequisite === null) {
            throw TaskMissing::forId($prerequisiteId);
        }

        if ($this->concernsSameTask($dependent, $prerequisite)) {
            throw TaskDependencyRefused::onItself($dependent->number);
        }

        if ($dependent->status->hasEnded()) {
            throw TaskDependencyRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        if ($dependent->status === TaskStatus::Started) {
            throw TaskDependencyRefused::dependentStarted($dependent->number);
        }

        if ($dependent->waitOn($prerequisite->id)->isDefined()) {
            throw TaskDependencyRefused::alreadyWaits($dependent->number, $prerequisite->number);
        }

        return $prerequisite;
    }

    /**
     * A wait may be removed only from a dependent that has not ended, and only when it exists.
     *
     * @throws TaskDependencyRefused
     */
    public function existingToRemove(Task $dependent, string $prerequisiteId): TaskDependency
    {
        if ($dependent->status->hasEnded()) {
            throw TaskDependencyRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        $wait = $dependent->waitOn($prerequisiteId);

        if ($wait->isEmpty()) {
            throw TaskDependencyRefused::noWait($dependent->number, TaskResolver::option($prerequisiteId)->resolve());
        }

        return $wait->get();
    }

    /**
     * @throws TaskDependencyRefused
     */
    public function assertNoCycle(Task $dependent, Task $prerequisite): void
    {
        $seen = [$prerequisite->id => true];
        $lastShown = [$prerequisite->id];

        while ($lastShown !== []) {
            $prerequisiteIds = $this->dependency->prerequisiteIdsFor($lastShown, self::MOST_TASKS_WALKED)->resolve();
            $next = $this->notSeenYet($prerequisiteIds, $seen);

            $this->assertNotCycling($dependent, $prerequisite, $next);

            foreach ($next as $id) {
                $seen[$id] = true;
            }

            $this->assertNotTooDeep($dependent, $seen);

            $lastShown = $next;
        }
    }

    /**
     * @param  list<string>  $prerequisiteIds
     * @param  array<string, true>  $seen
     * @return list<string>
     */
    private function notSeenYet(array $prerequisiteIds, array $seen): array
    {
        $unseen = collect($prerequisiteIds)->reject(fn (string $id) => isset($seen[$id]))->all();

        return array_values($unseen);
    }

    /** @param list<string> $next */
    private function assertNotCycling(Task $dependent, Task $prerequisite, array $next): void
    {
        if ($this->listsDependent($dependent, $next)) {
            throw TaskDependencyRefused::wouldCycle($dependent->number, $prerequisite->number);
        }
    }

    /** @param array<string, true> $seen */
    private function assertNotTooDeep(Task $dependent, array $seen): void
    {
        if ($this->exceedsTaskWalkLimit($seen)) {
            throw TaskDependencyRefused::tooDeep($dependent->number);
        }
    }

    /** @param  array<array-key, mixed>  $next */
    private function listsDependent(\Domain\Tasks\Models\Task $dependent, array $next): bool
    {
        return in_array($dependent->id, $next, true);
    }

    private function concernsSameTask(
        \Domain\Tasks\Models\Task $dependent,
        \Domain\Tasks\Models\Task $prerequisite,
    ): bool
    {
        return $dependent->id === $prerequisite->id;
    }

    /** @param  array<array-key, mixed>  $seen */
    private function exceedsTaskWalkLimit(array $seen): bool
    {
        return count($seen) > self::MOST_TASKS_WALKED;
    }
}
