<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Http\Data\RecordReaderData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\TaskStatusAction;
use Domain\Tasks\Models\Task;

/**
 * A task as the reader beside its list shows it, built from the model.
 */
final class TaskReaderData extends RecordReaderData
{
    private const string READER_RESULT = 'Result';

    private const string READER_CANCEL_REASON = 'Cancelled because';

    private const string READER_LOG = 'Log';

    /**
     * The task with its brief, its outcome once it has one, and its log in order.
     */
    public static function fromTask(Task $task): RecordReaderData
    {
        $lines = $task->logs()->inOrder()->get()->map->toReaderLine()->values()->all();

        $reader = self::titled($task->title)
            ->withMeta("Task {$task->number}")
            ->withState($task->status->label(), $task->status->tone())
            ->withFieldWhenSet(self::outcomeLabel($task), $task->outcome)
            ->withBody($task->brief)
            ->withSection(self::READER_LOG, $lines);

        $actions = TaskStatusAction::offeredFor($task->status);

        return array_reduce(
            $actions,
            static fn (
                RecordReaderData $reader,
                TaskStatusAction $action,
            ): RecordReaderData => self::withAction($task, $reader, $action),
            $reader,
        );
    }

    /**
     * What the reader calls the task's outcome: why it was cancelled, or its result.
     */
    private static function outcomeLabel(Task $task): string
    {
        if ($task->status === TaskStatus::Cancelled) {
            return self::READER_CANCEL_REASON;
        }

        return self::READER_RESULT;
    }

    /**
     * The reader with one action of the task on it.
     */
    private static function withAction(Task $task, RecordReaderData $reader, TaskStatusAction $action): RecordReaderData
    {
        return $action->addTo($reader, $task->id, $task->number);
    }
}
