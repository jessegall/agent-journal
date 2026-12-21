<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListItemGroupData;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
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
     * The task in the group of its status, with its number, and its last change below its title while it is under way.
     */
    public static function fromTask(Task $task): PanelItemData
    {
        $item = self::atRoute($task->id, $task->title, Icon::Todos, 'tasks.show')
            ->withIconStatus($task->status->iconStatus(), $task->status->label())
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($task)))
            ->inGroup(self::groupOf($task->status))
            ->withNote(self::noteOf($task));

        if (! $task->hasEnded()) {
            $item = $item->withLevels(TaskSettings::priorityOf($task), $task->complexity);
        }

        if ($task->status->is(TaskStatus::Open) || $task->hasEnded()) {
            return $item;
        }

        return $item->withLine(self::lineOf($task));
    }

    /**
     * The group a task of the status stands in.
     */
    private static function groupOf(TaskStatus $status): ListItemGroupData
    {
        $group = $status->isEnded() ? TaskStatus::Completed : $status;

        return ListItemGroupData::ofStatus($group, $group->label(), self::GROUP_ORDER, $status->isEnded());
    }

    /**
     * The number of the task, after its status when it was cancelled.
     */
    private static function noteOf(Task $task): string
    {
        if ($task->status->is(TaskStatus::Cancelled)) {
            return "{$task->status->label()} · {$task->number}";
        }

        return (string) $task->number;
    }

    /**
     * When the task last changed, with its newest log line when it has one.
     */
    private static function lineOf(Task $task): string
    {
        $parts = [$task->lastChangeAt()->ago(), $task->lastLog?->text];

        return implode(' · ', array_filter($parts));
    }
}
