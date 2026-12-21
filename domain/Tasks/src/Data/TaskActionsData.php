<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Dialogs\FormDialog;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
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
        return self::offered(TaskStatusAction::offeredFor($task->status), $task->id)
            ->withAction(self::dialogOf(__('tasks.actions.give'), GiveTaskDialog::class, $task))
            ->withAction(self::dialogOf(__('tasks.actions.move'), MoveTaskDialog::class, $task))
            ->withDelete(
                DeleteTaskCommand::class,
                $task->id,
                __('tasks.actions.delete_question'),
                __('tasks.actions.deleted'),
            );
    }

    /**
     * An action that opens the dialog about the task.
     *
     * @param  string  $label
     * @param  class-string<FormDialog>  $dialog
     * @param  Task  $task
     * @return PageActionData
     */
    private static function dialogOf(string $label, string $dialog, Task $task): PageActionData
    {
        return PageActionData::dialog($label, DialogReferenceData::forRecord($dialog, $task->id));
    }
}
