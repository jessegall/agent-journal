<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\Support;

use App\Bus\Contracts\AdvisoryLock;
use App\Support\IdList;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * Serialises every change of the graph of waits: first the lock of each project's graph the tasks belong to, in order,
 * held to the end of the transaction, then the task rows in the order of their ids, so two changes that could make a
 * cycle together never pass their checks at the same time.
 *
 * @property-read AdvisoryLock $advisoryLock
 *
 * @deprecated
 */
trait LocksTaskGraph
{
    /**
     * @return array{0: Task, 1: Task|null} the dependent and the prerequisite, both locked; no prerequisite when that
     *                                      task is gone and only its wait remains
     */
    private function lockTaskPair(string $dependentId, string $prerequisiteId): array
    {
        $locked = $this->lockTasks([$dependentId, $prerequisiteId]);

        return [
            $locked[$dependentId] ?? TaskResolver::one($dependentId)->locked()->resolve(),
            $locked[$prerequisiteId] ?? null,
        ];
    }

    /**
     * The task locked for a start: the graph of waits of its project first, then its own row, so a start and a
     * change of its waits never check against each other's stale state.
     */
    private function lockTaskForStart(Task $task): Task
    {
        return $this->lockTasks($task->id)[$task->id];
    }

    /**
     * Locks the wait graphs of every project these tasks are in, then each task row by id ascending: the one order
     * every wait change takes, so two changes never wait on each other.
     *
     * @param  string|list<string>  ...$ids
     * @return array<string, Task> the tasks by id, locked
     */
    private function lockTasks(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $distinct = array_unique($flatIds);
        $unique = array_values($distinct);

        $found = TaskResolver::collection($unique)->resolve();
        $projectOf = $found->keyBy('id')->map($this->graphProjectIdOf(...))->all();
        $graphs = $this->graphLockNamesOf($projectOf);
        sort($graphs);

        return $this->advisoryLock->lockAll($graphs, fn (): array => $this->lockedGraphTasks($projectOf));
    }

    private function graphProjectIdOf(Task $task): string|null
    {
        return $task->project_id;
    }

    /**
     * The name of the lock on the wait graph of the project, or of the tasks of no project.
     */
    private function graphLockNameOf(string|null $projectId = null): string
    {
        return 'task-waits:project:'.($projectId ?? 'none');
    }

    /**
     * @param  array<string, string|null>  $projectOf
     * @return list<string>
     */
    private function graphLockNamesOf(array $projectOf): array
    {
        $graphs = array_map($this->graphLockNameOf(...), $projectOf);
        $unique = array_unique($graphs);

        return array_values($unique);
    }

    /**
     * @param  array<string, string>  $projectOf
     * @return array<string, Task> the tasks by id, locked
     */
    private function lockedGraphTasks(array $projectOf): array
    {
        $taskIds = array_keys($projectOf);
        $tasks = TaskResolver::collection($taskIds)->locked()->resolve();

        return $tasks->keyBy('id')->all();
    }
}
