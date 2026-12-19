<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Tasks\Dto\TaskSummary;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;

/**
 * The reads and writes of the Tasks domain.
 */
final readonly class TasksApi implements DomainApi
{
    /**
     * The task with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<TaskResource>
     */
    public function find(string $id): Option
    {
        return Task::findById($id)->map(static fn (Task $task): TaskResource => $task->asResource());
    }

    /**
     * Returns the task with the id, and fails when there is none.
     */
    public function findOrFail(string $id): TaskResource
    {
        return Task::query()->findOrFail($id)->asResource();
    }

    /**
     * The first few tasks that have not ended and are not among the excluded ids, lowest number first.
     *
     * @param  int  $count
     * @param  list<string>  $excludedIds
     * @return list<TaskSummary>
     */
    public function firstOpen(int $count, array $excludedIds): array
    {
        $tasks = Task::query()->notEnded()->outsideIds($excludedIds)->lowestNumbersFirst($count)->get();

        return $tasks->map(TaskSummary::fromTask(...))->values()->all();
    }

    /**
     * The summaries of the tasks of the ids, by their id, read at once; a task that is gone is left out.
     *
     * @param  list<string>  $taskIds
     * @return array<string, TaskSummary>
     */
    public function summariesOf(array $taskIds): array
    {
        $tasks = Task::query()->findMany($taskIds);

        return $tasks->keyBy('id')->map(TaskSummary::fromTask(...))->all();
    }
}
