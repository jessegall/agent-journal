<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Models\Task;

/**
 * A task's actions, in its list item's menu, built from the model.
 */
final class TaskActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this task?';

    private const string DELETED = 'Task deleted.';

    /**
     * Deleting the task, once it is confirmed.
     */
    public static function fromTask(Task $task): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteTaskCommand::class,
            $task->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
