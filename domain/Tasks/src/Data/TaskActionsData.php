<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Dialogs\FormDialog;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Dialogs\GiveTaskDialog;
use Domain\Tasks\Http\Dialogs\MoveTaskDialog;
use Domain\Tasks\Http\TaskStatusAction;
use Domain\Tasks\Models\Task;

/**
 * A task's actions in its list item's menu and on its reader, built from the model.
 */
final class TaskActionsData extends RecordActionsData
{
    /**
     * The steps the task's status allows, giving and moving it, then deleting it.
     */
    public static function fromTask(Task $task): RecordActionsData
    {
        return self::ofStatus($task->status, $task->id);
    }

    /**
     * The actions of the task with the id, in the status.
     */
    public static function ofStatus(TaskStatus $status, string $taskId): RecordActionsData
    {
        return self::offered(TaskStatusAction::offeredFor($status), $taskId)
            ->withAction(self::dialogOf(__('tasks.actions.give'), GiveTaskDialog::class, $taskId))
            ->withAction(self::dialogOf(__('tasks.actions.move'), MoveTaskDialog::class, $taskId))
            ->withDelete(
                DeleteTaskCommand::class,
                $taskId,
                __('tasks.actions.delete_question'),
                __('tasks.actions.deleted'),
            );
    }

    /**
     * An action that opens the dialog about the task.
     *
     * @param  string  $label
     * @param  class-string<FormDialog>  $dialog
     * @param  string  $taskId
     * @return PageActionData
     */
    private static function dialogOf(string $label, string $dialog, string $taskId): PageActionData
    {
        return PageActionData::dialog($label, DialogReferenceData::forRecord($dialog, $taskId));
    }
}
