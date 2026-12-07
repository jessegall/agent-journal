<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ApplyTaskDependencies;

use Domain\Tasks\Commands\Support\TaskCommandHandler;
use Domain\Tasks\Dtos\TaskDependencyPair;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Exceptions\TaskGraphChanged;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Models\TaskDependencyHistory;
use Domain\Tasks\Support\TaskGraphLock;
use Domain\Tasks\Support\TaskGraphVersion;
use Domain\Tasks\Support\TaskDependencyGuard;

final readonly class ApplyTaskDependenciesHandler extends TaskCommandHandler
{
    public function __construct(
        private TaskGraphLock $lock,
        private TaskGraphVersion $version,
        private TaskDependencyGuard $rules,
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
    public function handle(ApplyTaskDependenciesCommand $command): string
    {
        $locked = $this->lock->lockAll([...$command->taskIds, ...$this->tasksNamed($command)]);

        if ($this->version->current($command->taskIds) !== $command->baseVersion) {
            throw TaskGraphChanged::since($command->baseVersion);
        }

        $removed = $this->removalTargets($command, $locked);

        $actor = $command->actor();
        $batchId = (string) str()->ulid();

        foreach ($removed as $wait) {
            TaskDependencyHistory::create($wait, TaskDependencyChange::Removed, $actor, null, $batchId);
            $wait->remove();
        }

        // Each add is checked against the graph as the earlier changes of this batch left it.
        foreach ($command->added as $pair) {
            $dependent = $locked[$pair->dependentTaskId];

            $prerequisite = $this->rules->assertCanAdd(
                $dependent,
                $locked[$pair->prerequisiteTaskId] ?? null,
                $pair->prerequisiteTaskId,
            );

            $this->rules->assertNoCycle($dependent, $prerequisite);
            $wait = TaskDependency::create($dependent, $prerequisite, $actor);
            TaskDependencyHistory::create($wait, TaskDependencyChange::Added, $actor, null, $batchId);
        }

        return $this->version->current($command->taskIds);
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
        foreach ([
            ...$command->removed,
            ...$command->added,
        ] as $pair) {
            $dependent = $locked[$pair->dependentTaskId];

            if (! $this->rules->canChange($dependent)) {
                throw TaskDependencyRefused::notEditable($dependent->number);
            }
        }

        return array_map(
            fn (TaskDependencyPair $pair) => $this->rules->existingToRemove(
                $locked[$pair->dependentTaskId],
                $pair->prerequisiteTaskId,
            ),
            $command->removed,
        );
    }
}
