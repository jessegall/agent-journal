<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListItemGroupData;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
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
     * The statuses in the order their groups stand; a cancelled task stands among the completed ones.
     */
    private const array GROUP_ORDER = [
        TaskStatus::Started,
        TaskStatus::Testing,
        TaskStatus::Blocked,
        TaskStatus::Open,
        TaskStatus::Completed,
    ];

    /**
     * The task in the group of its status, with its number and, when high or critical, its priority; below its title who
     * has it, with its last change while it is under way.
     */
    public static function fromTask(Task $task): PanelItemData
    {
        $item = self::atRoute($task->id, $task->title, Icon::Todos, 'tasks.show')
            ->withIconStatus($task->status->iconStatus(), $task->status->label())
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($task)))
            ->inGroup(self::groupOf($task->status))
            ->withNumber($task->number);

        if ($task->status->is(TaskStatus::Cancelled)) {
            return $item->withNote($task->status->label());
        }

        if (! $task->hasEnded() && TaskPriority::nearestTo($task->priority)->isPressing()) {
            $item = $item->withSettings(TaskSettings::priorityOnLineOf($task));
        }

        if ($task->status->is(TaskStatus::Open) || $task->hasEnded()) {
            return $item->withLine($task->holderName());
        }

        return $item->withLine(self::lineOf($task))->sayingAgeOf($task->lastChangeAt());
    }

    /**
     * The group a task of the status stands in.
     */
    public static function groupOf(TaskStatus $status): ListItemGroupData
    {
        $group = $status->isEnded() ? TaskStatus::Completed : $status;

        return ListItemGroupData::ofStatus($group, $group->label(), self::GROUP_ORDER, $status->isEnded());
    }

    /**
     * Who has the task and when it last changed.
     */
    private static function lineOf(Task $task): string
    {
        return $task->holderName().' · '.$task->lastChangeAt()->ago();
    }
}
