<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelItemFocusData;
use App\Http\Menus\RecordMenu;
use Domain\Tasks\Dto\ChatFocus;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\TaskListFacts;
use Domain\Tasks\Models\Task;

/**
 * A task as an item of the Tasks tab beside a chat, built from the model.
 */
final class TaskPanelItemData extends PanelItemData
{
    /**
     * The task in the group of its status, with its number and, below its title, its priority and who has it.
     */
    public static function fromTask(Task $task): PanelItemData
    {
        $item = self::atRoute($task->id, $task->title, Icon::Todos, 'tasks.show')
            ->withIconStatus($task->iconStatus(), $task->status->label())
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($task)))
            ->inGroup($task->status->group())
            ->endedWhen($task->hasEnded())
            ->withNumber($task->number)
            ->withFacts(TaskListFacts::of($task));

        if ($task->status->is(TaskStatus::Cancelled)) {
            return $item->withNote($task->status->label());
        }

        return $item;
    }

    /**
     * The item of a task in focus, marked as such.
     */
    public static function inFocus(PanelItemData $item, ChatFocus $focus): PanelItemData
    {
        $mark = new PanelItemFocusData(__('tasks.chat_panel.in_focus'), $focus->isWorking, $focus->since);

        return $item->withFocus($mark);
    }
}
