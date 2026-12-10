<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\Support;

use App\Agents\Enums\AccessType;
use App\Support\IdList;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Contracts\Auth\Access\Gate;
use PhpOption\Option;

/**
 * The rules every change of a wait follows, whether one wait changes or several at once, and the walk that refuses a
 * wait that would close a cycle; run under the graph lock, so no other change moves the graph meanwhile. The class
 * using it takes a Gate named gate.
 *
 * @property-read Gate $gate
 */
trait GuardsTaskDependencies
{
    use ResolvesTaskWaits;

    /**
     * Whether the current actor may change the waits of this task: it may edit it and the task has not ended.
     */
    private function canChangeWaits(Task $task): bool
    {
        $canEdit = $this->gate->allows(AccessType::Update->ability(), $task);

        return $canEdit && ! $task->status->hasEnded();
    }

    /**
     * A wait may be added only between two tasks, to a dependent that has neither ended nor started, once.
     *
     * @throws TaskMissing
     * @throws TaskDependencyRefused
     */
    private function assertCanAddWait(Task $dependent, Task|null $prerequisite, string $prerequisiteId): Task
    {
        $missing = TaskMissing::forId($prerequisiteId);
        $found = Option::fromValue($prerequisite)->getOrThrow($missing);

        $this->assertNotItself($dependent, $found);
        $this->assertDependentOpen($dependent);
        $this->assertNotWaitingYet($dependent, $found);

        return $found;
    }

    /**
     * A wait may be removed only from a dependent that has not ended, and only when it exists.
     *
     * @throws TaskDependencyRefused
     */
    private function removableWait(Task $dependent, string $prerequisiteId): TaskDependency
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
     * Each task these tasks wait on, once, as many as one step of a walk up the waits reads.
     *
     * @param  string|list<string>  ...$ids
     * @return array<int, string>
     */
    private function prerequisiteIdsOf(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $waits = $this->waitsOfTasks($flatIds);
        $prerequisiteIds = $waits->map(static fn (TaskDependency $wait): string => $wait->prerequisite_task_id);
        $walked = $prerequisiteIds->unique()->sort()->take(TaskDependency::MOST_WALKED);

        return $walked->values()->all();
    }

    /**
     * @throws TaskDependencyRefused
     */
    private function assertNoWaitCycle(Task $dependent, Task $prerequisite): void
    {
        $seen = [$prerequisite->id => true];
        $lastShown = [$prerequisite->id];

        while ($lastShown !== []) {
            $lastShown = $this->walkStep($dependent, $prerequisite, $lastShown, $seen);
        }
    }

    /**
     * Walks one step up the waits from the tasks last shown, marks the new ones seen and answers them.
     *
     * @param  list<string>  $lastShown
     * @param  array<string, true>  $seen
     * @return list<string>
     *
     * @throws TaskDependencyRefused
     */
    private function walkStep(Task $dependent, Task $prerequisite, array $lastShown, array &$seen): array
    {
        $prerequisiteIds = $this->prerequisiteIdsOf($lastShown);
        $next = $this->notSeenYet($seen, $prerequisiteIds);

        $this->assertNotCycling($dependent, $prerequisite, $next);

        foreach ($next as $id) {
            $seen[$id] = true;
        }

        $this->assertNotTooDeep($dependent, $seen);

        return $next;
    }

    /**
     * @throws TaskDependencyRefused
     */
    private function assertNotItself(Task $dependent, Task $prerequisite): void
    {
        if ($this->concernsSameTask($dependent, $prerequisite)) {
            throw TaskDependencyRefused::onItself($dependent->number);
        }
    }

    /**
     * @throws TaskDependencyRefused
     */
    private function assertDependentOpen(Task $dependent): void
    {
        if ($dependent->status->hasEnded()) {
            throw TaskDependencyRefused::dependentEnded($dependent->number, $dependent->status->value);
        }

        if ($dependent->status === TaskStatus::Started) {
            throw TaskDependencyRefused::dependentStarted($dependent->number);
        }
    }

    /**
     * @throws TaskDependencyRefused
     */
    private function assertNotWaitingYet(Task $dependent, Task $prerequisite): void
    {
        if ($dependent->waitOn($prerequisite->id)->isDefined()) {
            throw TaskDependencyRefused::alreadyWaits($dependent->number, $prerequisite->number);
        }
    }

    /**
     * @param  array<string, true>  $seen
     * @param  string|list<string>  ...$prerequisiteIds
     * @return list<string>
     */
    private function notSeenYet(array $seen, array|string ...$prerequisiteIds): array
    {
        $flatPrerequisiteIds = IdList::flatten($prerequisiteIds);

        $unseen = collect($flatPrerequisiteIds)->reject(fn (string $id) => isset($seen[$id]))->all();

        return array_values($unseen);
    }

    /**
     * @param  list<string>  $next
     */
    private function assertNotCycling(Task $dependent, Task $prerequisite, array $next): void
    {
        if ($this->listsDependent($dependent, $next)) {
            throw TaskDependencyRefused::wouldCycle($dependent->number, $prerequisite->number);
        }
    }

    /**
     * @param  array<string, true>  $seen
     */
    private function assertNotTooDeep(Task $dependent, array $seen): void
    {
        if ($this->exceedsTaskWalkLimit($seen)) {
            throw TaskDependencyRefused::tooDeep($dependent->number);
        }
    }

    /**
     * @param  array<array-key, mixed>  $next
     */
    private function listsDependent(Task $dependent, array $next): bool
    {
        return in_array($dependent->id, $next, true);
    }

    private function concernsSameTask(
        Task $dependent,
        Task $prerequisite,
    ): bool {
        return $dependent->id === $prerequisite->id;
    }

    /**
     * @param  array<array-key, mixed>  $seen
     */
    private function exceedsTaskWalkLimit(array $seen): bool
    {
        return count($seen) > TaskDependency::MOST_WALKED;
    }
}
