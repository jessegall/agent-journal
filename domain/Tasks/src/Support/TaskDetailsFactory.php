<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Support\Assign\AssignmentHolder;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Data\TaskExecution;
use Domain\Tasks\Data\TaskText;
use Domain\Tasks\Models\Task;
use PhpOption\Option;

/**
 * How a task becomes the details and texts a read shows; kept out of the exported Data classes.
 */
final readonly class TaskDetailsFactory
{
    /**
     * A task as a read shows it, without its long texts, with who holds it and how it runs.
     *
     * @param  Option<AssignmentHolder>  $holder
     */
    public static function details(Task $task, Option $holder, TaskExecution|null $execution): TaskDetails
    {
        $taskResource = $task->asResource();

        return TaskDetails::from([
            'id' => $taskResource->id,
            'number' => $taskResource->number,
            'title' => $taskResource->title,
            'status' => $taskResource->status,
            'revision' => $taskResource->revision,
            'holder' => $holder,
            'execution' => $execution,
        ]);
    }

    /**
     * A task's long texts.
     */
    public static function text(Task $task): TaskText
    {
        return TaskText::from($task->only(['brief', 'result_note', 'block_reason', 'cancel_reason']));
    }
}
