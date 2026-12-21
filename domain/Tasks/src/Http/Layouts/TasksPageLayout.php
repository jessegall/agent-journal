<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Illuminate\Database\Eloquent\Collection;
use Override;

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
    final public function title(): string
    {
        return __('tasks.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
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
        $primary = PageActionData::draft(__('tasks.actions.label'), DialogReferenceData::to(CreateTaskCommand::class));

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * Writing a task, on the landing page.
     */
    #[Override]
    final protected function ways(): array
    {
        $dialog = DialogReferenceData::to(CreateTaskCommand::class);

        $way = WayData::dialog(Icon::Todos, $dialog, __('tasks.landing.write.label'), __('tasks.landing.write.line'));

        return [$way];
    }

    /**
     * How many tasks are worked on, wait to be tried, are blocked and are open.
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $counts = [
            __('tasks.landing.line.working', ['count' => $this->countOf(TaskStatus::Started)]),
            __('tasks.landing.line.testing', ['count' => $this->countOf(TaskStatus::Testing)]),
            __('tasks.landing.line.blocked', ['count' => $this->countOf(TaskStatus::Blocked)]),
            __('tasks.landing.line.open', ['count' => $this->countOf(TaskStatus::Open)]),
        ];

        return new Some(implode(' · ', $counts));
    }

    /**
     * What waits for you, what is worked on now, what comes next and what was finished last.
     */
    #[Override]
    final protected function landingSections(): array
    {
        $waiting = $this->firstWith(TaskStatus::Blocked, TaskStatus::Testing)->map(self::stateLineOf(...));
        $working = $this->startedWithLastLog()->map(self::workLineOf(...));
        $next = $this->firstWith(TaskStatus::Open)->map(self::stateLineOf(...));

        $finishedTasks = $this->scoped(Task::query())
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
    private function startedWithLastLog(): Collection
    {
        $started = $this->firstWith(TaskStatus::Started);

        return $started->load('lastLog');
    }

    /**
     * The dialog of a new task.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text(
                'title',
                __('tasks.creation_forms.label.title'),
                __('tasks.creation_forms.placeholder.what_needs_doing'),
            ),
            CreationFieldData::multiline(
                'brief',
                __('tasks.creation_forms.label.brief'),
                __('tasks.creation_forms.placeholder.what_done_looks'),
            ),
            CreationFieldData::choice(
                'priority',
                __('tasks.reader.priority'),
                array_map(self::optionOf(...), array_reverse(TaskPriority::cases())),
                new Some((string) TaskPriority::Normal->value),
            ),
        ];

        $title = __('tasks.creation_forms.title');
        $submit = __('tasks.creation_forms.submit');

        return [CreationFormData::forCommand(CreateTaskCommand::class, $title, $fields, $submit)];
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
    private function countOf(TaskStatus $status): int
    {
        return $this->scoped(Task::query())->withStatuses($status)->count();
    }

    /**
     * A task with its number and state, and Open.
     */
    private static function stateLineOf(Task $task): ReaderLineData
    {
        return self::lineOf($task, $task->standing());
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

        $line = __('tasks.landing.task_line', [
            'number' => $task->number,
            'detail' => $detail,
        ]);

        return ReaderLineData::withLineAndAction($task->title, $line, $open);
    }

    /**
     * The first few tasks in one of the statuses, in the order they are to be done.
     *
     * @param  TaskStatus  ...$statuses
     * @return Collection<int, Task>
     */
    private function firstWith(TaskStatus ...$statuses): Collection
    {
        return $this->scoped(Task::query())
            ->withStatuses(...$statuses)
            ->nextFirst()
            ->limit(self::LANDING_MAXIMUM)
            ->get();
    }

    /**
     * A named priority as an option of the new task.
     */
    private static function optionOf(TaskPriority $priority): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => (string) $priority->value,
            'label' => $priority->label(),
        ]);
    }
}
