<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ApplyTaskDependencies;

use App\Actors\ActorReference;
use App\Bus\Contracts\AdvisoryLock;
use App\Support\IdList;
use Domain\Tasks\Commands\Support\GuardsTaskDependencies;
use Domain\Tasks\Commands\Support\LocksTaskGraph;
use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Commands\Support\VersionsTaskGraph;
use Domain\Tasks\Data\GraphVersion;
use Domain\Tasks\Data\TaskDependencyPair;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Exceptions\TaskGraphChanged;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Support\TaskGraphVersion;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class ApplyTaskDependenciesHandler extends TaskCommandHandler
{
    use GuardsTaskDependencies;
    use LocksTaskGraph;
    use VersionsTaskGraph;

    public function __construct(
        private AdvisoryLock $advisoryLock,
        private TaskGraphVersion $version,
        private Gate $gate,
    ) {}

    /**
     * The graph's new version, after every change was made under one batch; a graph changed since the base version, a
     * task the actor may not change, or any change a single wait change would refuse refuses the whole batch, and the
     * transaction leaves every wait as it was.
     *
     * @throws TaskGraphChanged
     * @throws TaskMissing
     * @throws TaskDependencyRefused
     */
    public function handle(ApplyTaskDependenciesCommand $command): GraphVersion
    {
        $taskIds = $command->taskIds;

        $locked = $this->lockTasks([...$taskIds, ...$this->tasksNamed($command)]);

        $this->assertGraphVersion($command);

        $removed = $this->removalTargets($command, $locked);

        $this->applyChanges($command, $removed, $locked);

        $version = $this->currentVersionOf($taskIds);

        return GraphVersion::of($version);
    }

    /**
     * Every task a change names, so each is locked with the plan's tasks.
     *
     * @return list<string>
     */
    private function tasksNamed(ApplyTaskDependenciesCommand $command): array
    {
        $pairIds = array_map(
            fn (TaskDependencyPair $pair) => [
                $pair->dependentTaskId,
                $pair->prerequisiteTaskId,
            ],
            [...$command->removed, ...$command->added],
        );

        return array_merge(...$pairIds);
    }

    /**
     * @param  array<string, Task>  $locked
     * @return list<TaskDependency>
     */
    private function removalTargets(ApplyTaskDependenciesCommand $command, array $locked): array
    {
        $removed = $command->removed;

        foreach ([
            ...$removed,
            ...$command->added,
        ] as $pair) {
            $dependent = $locked[$pair->dependentTaskId];

            if (! $this->canChangeWaits($dependent)) {
                throw TaskDependencyRefused::notEditable($dependent->number);
            }
        }

        return array_map(
            fn (TaskDependencyPair $pair) => $this->removableWait(
                $locked[$pair->dependentTaskId],
                $pair->prerequisiteTaskId,
            ),
            $removed,
        );
    }

    /**
     * @param  list<TaskDependency>  $removed
     * @param  array<string, Task>  $locked
     */
    private function applyChanges(ApplyTaskDependenciesCommand $command, array $removed, array $locked): void
    {
        $actor = $command->actor();
        $batchId = (string) str()->ulid();

        $this->removeDependencies($removed, $locked, $actor, $batchId);

        $this->addDependencies($command, $locked, $actor, $batchId);
    }

    private function assertGraphVersion(ApplyTaskDependenciesCommand $command): void
    {
        $baseVersion = $command->baseVersion;

        if ($this->hasChangedGraph($command, $baseVersion)) {
            throw TaskGraphChanged::since($baseVersion);
        }
    }

    /**
     * @param  list<TaskDependency>  $removed
     * @param  array<string, Task>  $locked
     */
    private function removeDependencies(array $removed, array $locked, ActorReference $actor, string $batchId): void
    {
        foreach ($removed as $wait) {
            $dependent = $locked[$wait->dependent_task_id];

            $wait->createTaskDependencyHistory(TaskDependencyChange::Removed, $actor, null, $batchId);
            $dependent->deleteTaskDependency($wait->id);
        }
    }

    /** @param array<string, Task> $locked */
    private function addDependencies(
        ApplyTaskDependenciesCommand $command,
        array $locked,
        ActorReference $actor,
        string $batchId,
    ): void {
        // Each add is checked against the graph as the earlier changes of this batch left it.
        foreach ($command->added as $pair) {
            $dependent = $locked[$pair->dependentTaskId];

            $prerequisite = $this->assertCanAddWait(
                $dependent,
                $locked[$pair->prerequisiteTaskId] ?? null,
                $pair->prerequisiteTaskId,
            );

            $this->assertNoWaitCycle($dependent, $prerequisite);
            $wait = $dependent->createTaskDependency($prerequisite, $actor);
            $wait->createTaskDependencyHistory(TaskDependencyChange::Added, $actor, null, $batchId);
        }
    }

    private function hasChangedGraph(
        ApplyTaskDependenciesCommand $command,
        string $baseVersion,
    ): bool {
        return $this->currentVersionOf($command->taskIds) !== $baseVersion;
    }

    /**
     * The version of the graph of the tasks as it stands now.
     *
     * @param  string|list<string>  ...$ids
     */
    private function currentVersionOf(array|string ...$ids): string
    {
        $flatIds = IdList::flatten($ids);

        $tasks = $this->graphTasksOf($flatIds);
        $edges = $this->graphEdgesOf($tasks, $flatIds);

        return $this->graphVersionOf($tasks, $edges);
    }
}
