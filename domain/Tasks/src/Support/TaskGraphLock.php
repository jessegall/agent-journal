<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Bus\AdvisoryLock;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\ExistingTaskResolver;
use Domain\Tasks\Resolvers\TaskResolver;

/**
 * Serialises every change of the graph of waits: first the lock of each environment the two tasks belong to, in
 * order, held to the end of the transaction, then the two task rows in the order of their ids. Two changes that could
 * make a cycle together never pass their checks at the same time.
 */
final readonly class TaskGraphLock
{
    /**
     * @param  TaskResolver<Task>  $task
     */
    public function __construct(
        private AdvisoryLock $advisoryLock,
    ) {}

    /**
     * @return array{0: Task, 1: Task|null} the dependent and the prerequisite, both locked; no prerequisite when that
     *                                      task is gone and only its wait remains
     */
    public function lock(string $dependentId, string $prerequisiteId): array
    {
        $locked = $this->lockAll([$dependentId, $prerequisiteId]);

        return [
            $locked[$dependentId] ?? TaskResolver::one($dependentId)->locked()->resolve(),
            $locked[$prerequisiteId] ?? null,
        ];
    }

    /**
     * The task locked for a start: the graph of waits of its project first, then its own row, so a start and a
     * change of its waits never check against each other's stale state.
     */
    public function lockForStart(Task $task): Task
    {
        return $this->lockAll([$task->id])[$task->id];
    }

    /**
     * Locks the wait graphs of every project these tasks are in, then each task row by id ascending: the one order
     * every wait change takes, so two changes never wait on each other.
     *
     * @param  list<string>  $ids
     * @return array<string, Task> the tasks by id, locked
     */
    public function lockAll(array $ids): array
    {
        $distinct = array_unique($ids);
        $unique = array_values($distinct);

        $tasks = ExistingTaskResolver::among($unique)->resolve();
        $projectOf = array_map(self::projectIdOf(...), $tasks);
        $graphs = $this->graphKeys($projectOf);
        sort($graphs);

        return $this->advisoryLock->lockAll($graphs, fn (): array => $this->lockedTasks($projectOf));
    }

    private static function projectIdOf(Task $task): string|null
    {
        return $task->project_id;
    }

    /**
     * The name of the lock on the wait graph of the project, or of the tasks of no project.
     */
    private function graphOf(string|null $projectId = null): string
    {
        return 'task-waits:project:'.($projectId ?? 'none');
    }

    /**
     * @param  array<string, string|null>  $projectOf
     * @return list<string>
     */
    private function graphKeys(array $projectOf): array
    {
        $graphs = array_map($this->graphOf(...), $projectOf);
        $unique = array_unique($graphs);

        return array_values($unique);
    }

    /**
     * @param  array<string, string>  $projectOf
     * @return array<string, Task> the tasks by id, locked
     */
    private function lockedTasks(array $projectOf): array
    {
        $taskIds = array_keys($projectOf);
        $sorted = array_map(strval(...), $taskIds);
        sort($sorted);
        $locked = [];

        foreach ($sorted as $id) {
            $locked[$id] = TaskResolver::one($id)->locked()->resolve();
        }

        return $locked;
    }
}
