<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Database\Eloquent\Collection;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every task, newest number first: the list every task page shows.
 *
 * @extends ListPageLayout<Task>
 */
abstract class TasksPageLayout extends ListPageLayout
{
    /**
     * The most tasks a section of the landing page lists.
     */
    private const int LANDING_MAXIMUM = 5;

    /**
     * The heading of the tasks page.
     */
    #[Override]
    final protected function title(): string
    {
        return __('tasks.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Task::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no tasks.
     */
    #[Override]
    final protected function filterType(): Option
    {
        return new Some(TaskListFilter::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Todos,
            'title' => __('tasks.empty_notice.title'),
            'text' => __('tasks.empty_notice.text'),
        ]);
    }

    /**
     * The primary action: a new task.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::draft(__('tasks.actions.label'), 'tasks.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * Writing a task, or asking an agent to draft one, on the start and landing pages.
     */
    #[Override]
    final protected function ways(): array
    {
        $writeAction = PageActionData::dialog(__('tasks.landing.write.label'), 'tasks.create');
        $draftAction = PageActionData::draft(__('tasks.landing.ask.label'), 'tasks.create');

        return [
            WayData::of(Icon::Todos, $writeAction, __('tasks.landing.write.line')),
            WayData::of(Icon::Agents, $draftAction, __('tasks.landing.ask.line')),
        ];
    }

    /**
     * How many tasks are worked on, wait to be tried, are blocked and are open.
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $counts = [
            __('tasks.landing.line.working', ['count' => self::countOf(TaskStatus::Started)]),
            __('tasks.landing.line.testing', ['count' => self::countOf(TaskStatus::Testing)]),
            __('tasks.landing.line.blocked', ['count' => self::countOf(TaskStatus::Blocked)]),
            __('tasks.landing.line.open', ['count' => self::countOf(TaskStatus::Open)]),
        ];

        return new Some(implode(' · ', $counts));
    }

    /**
     * What waits for you, what is worked on now, what comes next and what was finished last.
     */
    #[Override]
    final protected function landingSections(): array
    {
        $waiting = self::firstWith(TaskStatus::Blocked, TaskStatus::Testing)->map(self::stateLineOf(...));
        $working = self::startedWithLastLog()->map(self::workLineOf(...));
        $next = self::firstWith(TaskStatus::Open)->map(self::stateLineOf(...));

        $finishedTasks = Task::query()
            ->withStatuses(TaskStatus::Completed)
            ->lastChangedFirst(self::LANDING_MAXIMUM)
            ->get();

        $finished = $finishedTasks->map(self::resultLineOf(...));

        return [
            ReaderSectionData::counted(__('tasks.landing.waiting'), $waiting->values()->all()),
            ReaderSectionData::counted(__('tasks.landing.working'), $working->values()->all()),
            ReaderSectionData::counted(__('tasks.landing.next'), $next->values()->all()),
            ReaderSectionData::counted(__('tasks.landing.finished'), $finished->values()->all()),
        ];
    }

    /**
     * The first started tasks with their last log line loaded.
     *
     * @return Collection<int, Task>
     */
    private static function startedWithLastLog(): Collection
    {
        $started = self::firstWith(TaskStatus::Started);

        return $started->load('lastLog');
    }

    /**
     * The dialog of a new task.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', __('tasks.creation_forms.label.title'), __('tasks.creation_forms.placeholder.what_needs_doing')),
            CreationFieldData::multiline('brief', __('tasks.creation_forms.label.brief'), __('tasks.creation_forms.placeholder.what_done_looks')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateTaskCommand::class);
        $form = CreationFormData::of('tasks.create', __('tasks.creation_forms.title'), $fields, __('tasks.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('tasks.index');
    }

    /**
     * How many tasks are in the status.
     */
    private static function countOf(TaskStatus $status): int
    {
        return Task::query()->withStatuses($status)->count();
    }

    /**
     * A task with its number and state, and Open.
     */
    private static function stateLineOf(Task $task): ReaderLineData
    {
        return self::lineOf($task, $task->status->label());
    }

    /**
     * The text of a log line.
     */
    private static function textOf(TaskLog $log): string
    {
        return $log->text;
    }

    /**
     * A task being worked on, with its last log line under it.
     */
    private static function workLineOf(Task $task): ReaderLineData
    {
        $lastLog = $task->findLastLog()->map(self::textOf(...))->getOrElse($task->status->label());

        return self::lineOf($task, $lastLog);
    }

    /**
     * A finished task with its result under it.
     */
    private static function resultLineOf(Task $task): ReaderLineData
    {
        return self::lineOf($task, $task->outcome->getOrElse($task->status->label()));
    }

    /**
     * A task as a line of the landing page: its title, its number with a detail under it, and Open.
     */
    private static function lineOf(Task $task, string $detail): ReaderLineData
    {
        $open = PageActionData::visit(__('tasks.landing.open'), route('tasks.show', $task->id));
        $line = __('tasks.landing.task_line', ['number' => $task->number, 'detail' => $detail]);

        return ReaderLineData::withLineAndAction($task->title, $line, $open);
    }

    /**
     * The first few tasks in one of the statuses, lowest number first.
     *
     * @param  TaskStatus  ...$statuses
     * @return Collection<int, Task>
     */
    private static function firstWith(TaskStatus ...$statuses): Collection
    {
        return Task::query()->withStatuses(...$statuses)->lowestNumbersFirst(self::LANDING_MAXIMUM)->get();
    }
}
