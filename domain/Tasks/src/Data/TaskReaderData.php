<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\RecordReaderData;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Enums\TaskPriority;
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
            ->withBodyTitle(__('tasks.reader.brief'))
            ->withLeadingSectionWhenSet(self::outcomeLabel($task), $task->outcome)
            ->withSettings([self::prioritySettingOf($task), self::complexitySettingOf($task)]);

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
     * The priorities the task can be given, its own marked.
     */
    private static function prioritySettingOf(Task $task): ReaderSettingData
    {
        $choices = [];

        foreach (TaskPriority::offeredWith($task->priority) as $priority) {
            $isCurrent = $priority === $task->priority;

            $choices[] = self::choiceOf($task, 'priority', $priority, self::priorityLabelOf($priority), $isCurrent);
        }

        return ReaderSettingData::from([
            'title' => __('tasks.reader.priority'),
            'choices' => $choices,
        ]);
    }

    /**
     * The complexities the task can be given, its own marked; none is marked while nobody said.
     */
    private static function complexitySettingOf(Task $task): ReaderSettingData
    {
        $choices = [];

        foreach (range(1, 5) as $complexity) {
            $isCurrent = $task->complexity->select($complexity)->isDefined();

            $choices[] = self::choiceOf($task, 'complexity', $complexity, (string) $complexity, $isCurrent);
        }

        return ReaderSettingData::from([
            'title' => __('tasks.reader.complexity'),
            'choices' => $choices,
        ]);
    }

    /**
     * A choice that gives the task the value.
     */
    private static function choiceOf(
        Task $task,
        string $field,
        int $value,
        string $label,
        bool $isCurrent,
    ): ReaderChoiceData {
        $action = PageActionData::ofCommand($label, UpdateTaskCommand::class, $task->id, [$field => $value]);

        return ReaderChoiceData::ofAction($action, $isCurrent);
    }

    /**
     * The number of the priority, with its name when it has one.
     */
    private static function priorityLabelOf(int $priority): string
    {
        $label = TaskPriority::labelOf($priority);

        return $label === (string) $priority ? $label : "{$priority} · {$label}";
    }
}
