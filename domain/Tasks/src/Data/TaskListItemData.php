<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Tasks\Models\Task;

/**
 * A task as an item of its list, built from the model.
 */
final class TaskListItemData extends ListPageItemData
{
    /**
     * The task as an item of the tasks list.
     */
    public static function fromTask(Task $task): ListPageItemData
    {
        $href = route('tasks.show', $task->id);
        $label = "Task {$task->number} · {$task->title}";
        $standing = $task->status->label();

        return self::of($task->id, $label, Icon::Todos, $href)->withLine($standing);
    }
}
