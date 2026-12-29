<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Overview\ShortList;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Collection;

/**
 * Writes the line that shows a task in the overview of its holder.
 */
final readonly class TaskLineWriter
{
    public function __construct(private TaskPriorityReader $priorities) {}

    /**
     * A line for each task, in their order.
     *
     * @param  Collection<int, covariant Task>  $tasks
     * @return list<string>
     */
    public function linesOf(Collection $tasks): array
    {
        $this->priorities->load($tasks);

        return $tasks->map(self::lineOf(...))->values()->all();
    }

    /**
     * A line for each of the first tasks the query finds, in its order, and one that counts the others.
     *
     * @param  ModelQuery<Task>  $tasks
     * @return list<string>
     */
    public function shortLinesOf(ModelQuery $tasks): array
    {
        return ShortList::ofQuery($tasks->withDecidedPriorities(), self::lineOf(...), 'tasks.overview.left_out');
    }

    /**
     * The task with its id, its status and its title.
     */
    private static function lineOf(Task $task): string
    {
        return __('tasks.overview.task', [
            'id' => $task->id,
            'number' => $task->number,
            'status' => $task->standing(),
            'title' => $task->title,
        ]);
    }
}
