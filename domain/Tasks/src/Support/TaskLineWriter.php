<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Tasks\Models\Task;
use Illuminate\Support\Collection;

/**
 * Writes the line that shows a task in the overview of its holder.
 */
final readonly class TaskLineWriter
{
    /**
     * A line for each task, in their order.
     *
     * @param  Collection<int, covariant Task>  $tasks
     * @return list<string>
     */
    public function linesOf(Collection $tasks): array
    {
        return $tasks->map(self::lineOf(...))->values()->all();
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
