<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelItemFocusData;
use App\Http\Menus\RecordMenu;
use Domain\Tasks\Dto\ChatFocus;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\TaskSettings;
use Domain\Tasks\Models\Task;

/**
 * A task as an item of the Tasks tab beside a chat, built from the model.
 */
final class TaskPanelItemData extends PanelItemData
{
    /**
     * The task in the group of its status, with its number and, when high or critical, its priority; below its title who
     * has it, with its last change while it is under way.
     */
    public static function fromTask(Task $task): PanelItemData
    {
        $item = self::atRoute($task->id, $task->title, Icon::Todos, 'tasks.show')
            ->withIconStatus($task->status->iconStatus(), $task->status->label())
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($task)))
            ->inGroup($task->status->group())
            ->endedWhen($task->hasEnded())
            ->withNumber($task->number);

        if ($task->status->is(TaskStatus::Cancelled)) {
            return $item->withNote($task->status->label());
        }

        if (! $task->hasEnded() && TaskPriority::nearestTo($task->priorityThatCounts())->isPressing()) {
            $item = $item->withSettings(TaskSettings::priorityOnLineOf($task));
        }

        if ($task->status->is(TaskStatus::Open) || $task->hasEnded()) {
            return $item->withLine($task->holderName());
        }

        return $item->withLine(self::lineOf($task))->sayingAgeOf($task->lastChangeAt());
    }

    /**
     * The item of a task in focus: marked as such, with only the name of its agent below the title.
     */
    public static function inFocus(PanelItemData $item, Task $task, ChatFocus $focus): PanelItemData
    {
        $mark = new PanelItemFocusData(__('tasks.chat_panel.in_focus'), $focus->isWorking, $focus->since);

        return $item->withLine($task->holderName())->withFocus($mark);
    }

    /**
     * Who has the task and when it last changed.
     */
    private static function lineOf(Task $task): string
    {
        return $task->holderName().' · '.$task->lastChangeAt()->ago();
    }
}
