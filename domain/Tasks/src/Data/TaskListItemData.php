<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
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

        $label = __('tasks.list_item.from_task.label', [
            'number' => $task->label(),
            'title' => $task->title,
        ]);

        $standing = implode(' · ', [$task->standing(), $task->holderName()]);

        $item = self::of($task->id, $label, Icon::Todos, $href)->withLine($standing);

        return $item->withIconStatus($task->status->iconStatus(), $task->status->label());
    }
}
