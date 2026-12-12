<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Http\Data\RecordActionsData;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Http\TaskStatusAction;
use Domain\Tasks\Models\Task;

/**
 * A task's actions in its list item's menu and on its reader, built from the model.
 */
final class TaskActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this task?';

    private const string DELETED = 'Task deleted.';

    /**
     * The steps the task's status allows, then deleting it.
     */
    public static function fromTask(Task $task): RecordActionsData
    {
        return self::offered(TaskStatusAction::offeredFor($task->status), $task->id)
            ->withDelete(DeleteTaskCommand::class, $task->id, self::DELETE_QUESTION, self::DELETED);
    }
}
