<?php

declare(strict_types=1);

namespace Domain\Tasks\Repositories\Support;

use App\Actors\Contracts\CurrentActor;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Tasks\Contracts\TaskProgressCounter as TaskProgressCounterContract;
use Domain\Tasks\Dtos\TaskProgress;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Counts the progress of the tasks another domain names by id, without that domain reading the tasks table. Every
 * agent and the user read every task, but a read needs someone acting in this request.
 */
#[Scoped]
final readonly class TaskProgressCounter implements TaskProgressCounterContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private TaskResolver $task,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    /**
     * @param  list<string>  $ids
     */
    public function progressOf(array $ids): TaskProgress
    {
        $this->actors->actor();

        return $this->progressOfPlaced($ids);
    }

    /**
     * @param  list<string>  $ids
     */
    public function progressOfPlaced(array $ids): TaskProgress
    {
        $statuses = $this->task->statusesById($ids)->resolve();
        $states = array_map(fn (TaskStatus $status) => $status->value, $statuses);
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

        $stateOfTask = $this->task->statusesById($allTaskIds)->resolve();

        return array_map(fn (array $taskIds) => self::progressOfTasks($taskIds, $stateOfTask), $idGroups);
    }

    /**
     * @param  list<string>  $ids
     * @param  array<string, TaskStatus>  $stateOfTask
     */
    private static function progressOfTasks(array $ids, array $stateOfTask): TaskProgress
    {
        $known = array_values(array_filter($ids, fn (string $taskId) => isset($stateOfTask[$taskId])));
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
