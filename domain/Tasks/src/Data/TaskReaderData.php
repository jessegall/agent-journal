<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\RecordReaderData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\TaskSettings;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use Domain\Tasks\Commands\RemoveTaskWait\RemoveTaskWaitCommand;
use Domain\Tasks\Dto\TaskWaitLine;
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
            ->withFoldedBody()
            ->withLeadingSectionWhenSet(self::outcomeLabel($task), $task->outcome)
            ->withSectionWhenSet(__('tasks.reader.waits'), self::waitsOf($task))
            ->withSettings(self::settingsOf($task));

        foreach ($task->decidedPriority() as $decided) {
            $reader = $reader->withPills([TaskSettings::pillOf($decided)]);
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
     * Why the task is blocked and what it waits for, each wait with its link and a way to take it away.
     *
     * @param  Task  $task
     * @return list<ReaderLineData>
     */
    private static function waitsOf(Task $task): array
    {
        $lines = [];

        foreach ($task->blocked_reason as $reason) {
            $lines[] = ReaderLineData::from(['text' => $reason]);
        }

        foreach ($task->waitLines() as $wait) {
            $lines[] = self::waitLine($task, $wait);
        }

        return $lines;
    }

    /**
     * One wait of the task.
     */
    private static function waitLine(Task $task, TaskWaitLine $wait): ReaderLineData
    {
        $line = ['text' => $wait->text];

        foreach ($wait->address as $address) {
            $line['href'] = $address;
        }

        foreach ($wait->waitId as $waitId) {
            $address = ReaderActionAddress::of(RemoveTaskWaitCommand::class, $task->id, ['waitId' => $waitId]);

            $line['action'] = PageActionData::post(__('tasks.actions.remove_wait'), $address);
        }

        return ReaderLineData::from($line);
    }

    /**
     * The settings a user chooses for the task: a decided priority is none of them.
     *
     * @param  Task  $task
     * @return list<ReaderSettingData>
     */
    private static function settingsOf(Task $task): array
    {
        $complexity = TaskSettings::complexityOf($task);

        if ($task->decidedPriority()->isDefined()) {
            return [$complexity];
        }

        return [TaskSettings::priorityOf($task), $complexity];
    }

    /**
     * The number of the task, below its title.
     */
    private static function metaOf(Task $task): string
    {
        return __('tasks.from_task.with_meta', ['number' => $task->label()]);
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
}
