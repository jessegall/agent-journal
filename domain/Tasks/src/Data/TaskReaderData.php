<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CodeBlockData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderNoticeData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordReaderData;
use Domain\Tasks\Commands\RemoveTaskWait\RemoveTaskWaitCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Dto\TaskUserStep;
use Domain\Tasks\Dto\TaskWaitLine;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\TaskSettings;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Container;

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
        $need = self::needOf($task);

        $reader = self::ofStatus($task->title, Icon::Todos, $task->iconStatus(), self::metaOf($task))
            ->withState(ReaderStateData::of($task->status->label(), $task->status->tone()))
            ->withMarkdownBodyWhenSet($task->brief)
            ->withBodyTitle(__('tasks.reader.brief'))
            ->withFoldedBody()
            ->withLeadingSectionWhenSet(self::outcomeLabel($task), $task->outcome)
            ->withSectionWhenSet(__('tasks.reader.waits'), self::waitsOf($task, $need))
            ->withSettings(self::settingsOf($task));

        foreach ($need as $notice) {
            $reader = $reader->withNotice($notice);
        }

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
     * Why the task needs a user, with the button that solves it; none for one that needs nobody.
     *
     * @param  Task  $task
     * @return Option<ReaderNoticeData>
     */
    private static function needOf(Task $task): Option
    {
        if (! $task->needsUser()) {
            return new None();
        }

        foreach ($task->waitLines() as $wait) {
            foreach ($wait->userStep as $step) {
                if (! self::mayTake($step)) {
                    return new Some(self::needNotice(__('tasks.waits.approval.not_yours')));
                }

                foreach ($step->postAddress as $address) {
                    $post = PageActionData::post($step->action, $address);

                    return new Some(self::needNotice($step->about, new Some($post), new Some($step)));
                }

                $action = $wait->address->map(static fn (string $address): PageActionData => PageActionData::visit(
                    $step->action,
                    $address,
                ));

                return new Some(self::needNotice($step->about, $action));
            }
        }

        return new Some(match (true) {
            $task->status->is(TaskStatus::Blocked) => self::needNotice(
                $task->blocked_reason->getOrElse($task->status->label()),
                new Some(self::unblockOf($task)),
            ),
            $task->status->is(TaskStatus::Testing) => self::needNotice(__('tasks.needs_user.testing')),
            default => self::needNotice(__('tasks.needs_user.open')),
        });
    }

    /**
     * Whether the step is for who reads the task.
     */
    private static function mayTake(TaskUserStep $step): bool
    {
        foreach ($step->deciderActorIds as $ids) {
            $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

            return in_array($viewer->actorId(), $ids, true);
        }

        return true;
    }

    /**
     * The notice at the top of a task that needs a user, with the command of the step when it has one to read.
     *
     * @param  string  $text
     * @param  Option<PageActionData>  $action
     * @param  Option<TaskUserStep>  $step
     * @return ReaderNoticeData
     */
    private static function needNotice(
        string $text,
        Option $action = new None(),
        Option $step = new None(),
    ): ReaderNoticeData {
        $notice = [
            'isDanger' => false,
            'title' => __('tasks.landing.waiting'),
            'text' => $text,
        ];

        foreach ($action as $offered) {
            $notice['action'] = $offered;
        }

        foreach ($step as $taken) {
            foreach ($taken->command as $command) {
                $notice['code'] = CodeBlockData::of('task-check', $command, new Some('sh'));
            }

            foreach ($taken->footnote as $footnote) {
                $notice['footnote'] = $footnote;
            }
        }

        return ReaderNoticeData::from($notice);
    }

    /**
     * The button that opens a blocked task again.
     */
    private static function unblockOf(Task $task): PageActionData
    {
        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Open]);

        return PageActionData::post(__('tasks.actions.unblock'), $address);
    }

    /**
     * What the task waits for, each wait with its link and a way to take it away, under why it is blocked unless the
     * notice says that already.
     *
     * @param  Task  $task
     * @param  Option<ReaderNoticeData>  $need
     * @return list<ReaderLineData>
     */
    private static function waitsOf(Task $task, Option $need): array
    {
        $lines = [];
        $said = $need->map(static fn (ReaderNoticeData $notice): string => $notice->text);

        foreach ($task->blocked_reason as $reason) {
            if ($said->select($reason)->isEmpty()) {
                $lines[] = ReaderLineData::from(['text' => $reason]);
            }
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
