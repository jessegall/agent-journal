<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\Contracts\CurrentActor;
use App\Support\IdList;
use Domain\Tasks\Contracts\TaskProgressCounter as TaskProgressCounterContract;
use Domain\Tasks\Dtos\TaskProgress;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * Counts the progress of the tasks another domain names by id, without that domain reading the tasks table. Every
 * agent and the user read every task, but a read needs someone acting in this request.
 */
#[Scoped]
final readonly class TaskProgressCounter implements TaskProgressCounterContract
{
    public function __construct(
        private CurrentActor $actors,
    ) {}

    /**
     * @param  iterable<TaskResource>  $tasks
     */
    public function progressOf(iterable $tasks): TaskProgress
    {
        $states = [];

        foreach ($tasks as $task) {
            $states[] = $task->status->value;
        }

        $countByState = array_count_values($states);

        return self::progressOfStates($countByState);
    }

    /**
     * The progress of each group of tasks, read with one query: a phase's tasks, a plan's tasks.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, list<string>>  $idGroups
     * @return array<TKey, TaskProgress>
     */
    public function progressByGroup(array $idGroups): array
    {
        $this->actors->actor();
        $groups = array_values($idGroups);
        $allTaskIds = array_merge(...$groups);

        $found = TaskResolver::collection($allTaskIds)->resolve();
        $stateOfTask = $found->pluck('status', 'id')->all();

        return array_map(fn (array $taskIds) => self::progressOfTasks($stateOfTask, $taskIds), $idGroups);
    }

    /**
     * @param  string|list<string>  ...$ids
     * @param  array<string, TaskStatus>  $stateOfTask
     */
    private static function progressOfTasks(array $stateOfTask, array|string ...$ids): TaskProgress
    {
        $flatIds = IdList::flatten($ids);

        $known = array_values(array_filter($flatIds, fn (string $taskId) => isset($stateOfTask[$taskId])));
        $stateValues = array_map(fn (string $taskId) => $stateOfTask[$taskId]->value, $known);

        return self::progressOfStates(array_count_values($stateValues));
    }

    /**
     * @param  array<array-key, int>  $byState  Counts by state value, omitting states with no tasks.
     */
    private static function progressOfStates(array $byState): TaskProgress
    {
        $taskCounts = [
            ...array_fill_keys(array_column(TaskStatus::cases(), 'value'), 0),
            ...$byState,
        ];

        $total = array_sum($taskCounts);

        return new TaskProgress(
            done: $taskCounts[TaskStatus::Finished->value],
            started: $taskCounts[TaskStatus::Started->value],
            blocked: $taskCounts[TaskStatus::Blocked->value],
            total: $total,
            cancelled: $taskCounts[TaskStatus::Cancelled->value],
        );
    }
}
