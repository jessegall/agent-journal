<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

/**
 * A task as the reader beside its list shows it, built from the model.
 */
final class TaskReaderData extends RecordReaderData
{
    /**
     * The task with its brief, its outcome once it has one, and when it was added and last changed beside them; its page
     * adds the log.
     */
    public static function fromTask(Task $task): RecordReaderData
    {
        $reader = self::ofStatus($task->title, Icon::Todos, $task->status->iconStatus(), self::metaOf($task))
            ->withMarkdownBodyWhenSet($task->brief)
            ->withSectionWhenSet(self::outcomeLabel($task), self::linesOf($task->outcome));

        foreach (Option::fromValue($task->lastLog?->created_at) as $lastLogTime) {
            $reader = $reader->withFact(__('tasks.reader.last_log', ['time' => $lastLogTime->ago()]));
        }

        foreach (Option::fromValue($task->created_at) as $addedAt) {
            $reader = $reader->withTimeField(__('tasks.reader.added'), $addedAt->toImmutable());
        }

        foreach (Option::fromValue($task->updated_at) as $changedAt) {
            $reader = $reader->withTimeField(__('tasks.reader.changed'), $changedAt->toImmutable());
        }

        return $reader;
    }

    /**
     * The number of the task, below its title.
     */
    private static function metaOf(Task $task): string
    {
        return __('tasks.from_task.with_meta', ['number' => $task->number]);
    }

    /**
     * What the reader calls the task's outcome: why it was cancelled, or its result.
     */
    private static function outcomeLabel(Task $task): string
    {
        if ($task->status->is(TaskStatus::Cancelled)) {
            return __('tasks.reader_cancel_reason');
        }

        return __('tasks.reader_result');
    }

    /**
     * The text as the one line of a section; no line without a text.
     *
     * @param  Option<string>  $text
     * @return list<ReaderLineData>
     */
    private static function linesOf(Option $text = new None()): array
    {
        return [...$text->map(static fn (string $line): ReaderLineData => ReaderLineData::from(['text' => $line]))];
    }
}
