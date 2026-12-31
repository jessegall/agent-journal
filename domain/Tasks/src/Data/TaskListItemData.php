<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Tasks\Dto\TaskWaitLine;
use Domain\Tasks\Http\TaskListFacts;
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

        $waiting = array_map(static fn (TaskWaitLine $line): string => $line->text, $task->waitLines());
        $standing = implode(' · ', [$task->standing(), ...$waiting]);

        $item = self::of($task->id, $label, Icon::Todos, $href)->withLine($standing);

        $words = Option::when($waiting !== [], implode(' · ', $waiting));
        $facts = TaskListFacts::of($task, $words);

        return $item->withIconStatus($task->iconStatus(), $task->status->label())->withFacts($facts);
    }
}
