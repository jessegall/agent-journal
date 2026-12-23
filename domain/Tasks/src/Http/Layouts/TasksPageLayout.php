<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\None;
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
use App\Http\Filters\ListFilterGroup;
use App\Http\Layouts\ListPageLayout;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UndoTaskProjects\UndoTaskProjectsCommand;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Dialogs\ChooseTaskProjectsDialog;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Domain\Tasks\Models\TaskProjectChoice;
use Domain\Tasks\Support\TaskChoices;
use Domain\Tasks\Support\TaskProjectReader;
use Domain\Tasks\Support\TaskReceivers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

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
     * The value of the filter that shows the tasks whose holder is gone.
     */
    private const string NEEDS_HOLDER = 'needed';

    /**
     * The value of the filter that shows the tasks nobody chose a project for yet.
     */
    private const string PROJECT_NOT_CHOSEN = 'unknown';

    /**
     * The value of a filter that leaves nothing out.
     */
    private const string ALL = 'all';

    #[Hidden, FromContainer(TaskChoices::class)]
    public TaskChoices $choices;

    #[Hidden, FromContainer(ActorNameReader::class)]
    public ActorNameReader $names;

    #[Hidden, FromContainer(TaskProjectReader::class)]
    public TaskProjectReader $projectNames;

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
        return new ListQuery(Task::query()->with('holder')->withProject()->newestNumberFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function filterType(): Option
    {
        return new Some(TaskListFilter::class);
    }

    /**
     * Who has a task and the project it is for, each left out on a page that shows one of them.
     */
    #[Override]
    final protected function filterGroups(): array
    {
        $groups = [];

        if ($this->shownHolder()->isEmpty()) {
            $title = __('tasks.creation_forms.label.holder');

            $groups[] = new ListFilterGroup('holder', $title, $this->holderChoices(), self::narrowToHolder(...));
        }

        if ($this->shownProject()->isEmpty()) {
            $title = __('tasks.creation_forms.label.project');

            $groups[] = new ListFilterGroup('project', $title, $this->projectChoices(), self::narrowToProject(...));
        }

        return $groups;
    }

    /**
     * The one actor whose tasks the page shows; none for a page with the tasks of all.
     *
     * @return Option<string>
     */
    protected function shownHolder(): Option
    {
        return new None();
    }

    /**
     * The one project whose tasks the page shows; none for a page with those of all.
     *
     * @return Option<string>
     */
    protected function shownProject(): Option
    {
        return new None();
    }

    /**
     * All, the user, anyone, those that need somebody, and each other that has a task.
     *
     * @return array<string, string>
     */
    private function holderChoices(): array
    {
        $holderIds = $this->scoped(Task::query())->holderIds()->toBase()->pluck('holder_actor_id')->all();
        $names = $this->names->namesOf(array_values(array_diff($holderIds, [$this->choices->viewerId()])));

        asort($names);

        return [
            self::ALL => __('tasks.filters.groups.all'),
            $this->choices->viewerId() => __('tasks.holder.me'),
            TaskReceivers::ANYONE => __('tasks.holder.anyone'),
            self::NEEDS_HOLDER => __('tasks.holder.needed'),
            ...$names,
        ];
    }

    /**
     * All, no project, each project, and not chosen yet while there are such tasks.
     *
     * @return array<string, string>
     */
    private function projectChoices(): array
    {
        $choices = [
            self::ALL => __('tasks.filters.groups.all'),
            ...array_column($this->choices->projects(), 'label', 'value'),
        ];

        if (! $this->scoped(Task::query())->ofUnknownProject()->exists()) {
            return $choices;
        }

        return [
            ...$choices,
            self::PROJECT_NOT_CHOSEN => __('tasks.project.unknown'),
        ];
    }

    /**
     * Keeps the tasks of the chosen holder.
     *
     * @param  Builder<covariant Model>  $query
     * @param  string  $holder
     */
    private static function narrowToHolder(Builder $query, string $holder): void
    {
        match ($holder) {
            TaskReceivers::ANYONE => $query->scopes(['forAnyone', 'notEnded']),
            self::NEEDS_HOLDER => $query->scopes(['needingHolder']),
            default => $query->scopes(['heldBy' => [$holder]]),
        };
    }

    /**
     * Keeps the tasks of the chosen project, those without one, or those nobody chose one for yet.
     *
     * @param  Builder<covariant Model>  $query
     * @param  string  $project
     */
    private static function narrowToProject(Builder $query, string $project): void
    {
        match ($project) {
            ProjectRecords::NO_PROJECT => $query->scopes(['ofNoProject']),
            self::PROJECT_NOT_CHOSEN => $query->scopes(['ofUnknownProject']),
            default => $query->scopes(['ofProject' => [$project]]),
        };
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

        $menuActions = $this->oldTaskActions();

        if ($menuActions === []) {
            return PageActionSetData::withPrimary($primary);
        }

        return PageActionSetData::withMenu($primary, $menuActions);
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
     * What needs somebody, what waits for you, what is worked on now, what comes next and what was finished last.
     */
    #[Override]
    final protected function landingSections(): array
    {
        $waiting = $this->firstWith(TaskStatus::Blocked, TaskStatus::Testing);
        $working = $this->startedWithLastLog();
        $next = $this->firstWith(TaskStatus::Open);

        $finished = $this->scoped(Task::query())
            ->withStatuses(TaskStatus::Completed)
            ->lastChangedFirst(self::LANDING_MAXIMUM)
            ->get();

        $needing = $this->scoped(Task::query())
            ->needingHolder()
            ->nextFirst()
            ->limit(self::LANDING_MAXIMUM)
            ->get();

        $tasks = new Collection([...$waiting, ...$working, ...$next, ...$finished, ...$needing]);

        $this->projectNames->load($tasks);

        $needingLines = $needing->map(self::stateLineOf(...))->values()->all();
        $waitingLines = $waiting->map(self::stateLineOf(...))->values()->all();
        $workingLines = $working->map(self::workLineOf(...))->values()->all();
        $nextLines = $next->map(self::stateLineOf(...))->values()->all();
        $finishedLines = $finished->map(self::resultLineOf(...))->values()->all();

        return [
            ReaderSectionData::from([
                'title' => __('tasks.old_tasks.section'),
                'lines' => $this->oldTaskLines(),
            ]),
            ReaderSectionData::counted(__('tasks.landing.needs_holder'), $needingLines),
            ReaderSectionData::counted(__('tasks.landing.waiting'), $waitingLines),
            ReaderSectionData::counted(__('tasks.landing.working'), $workingLines),
            ReaderSectionData::counted(__('tasks.landing.next'), $nextLines),
            ReaderSectionData::counted(__('tasks.landing.finished'), $finishedLines),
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
            CreationFieldData::choice(
                'holder',
                __('tasks.creation_forms.label.holder'),
                $this->choices->holders(),
                $this->shownHolder()->orElse(new Some($this->choices->viewerId())),
            ),
            CreationFieldData::choice(
                'project',
                __('tasks.creation_forms.label.project'),
                $this->choices->projects(),
                $this->shownProject()->orElse(new Some(ProjectRecords::NO_PROJECT)),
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
            'number' => $task->label(),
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
            ->where('needs_holder', false)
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

    /**
     * Choosing the projects of older tasks while some have none, and undoing each choice of the last days.
     *
     * @return list<PageActionData>
     */
    private function oldTaskActions(): array
    {
        if (! $this->showsAll()) {
            return [];
        }

        $choose = Task::query()->ofUnknownProject()->exists() ? [self::chooseProjectsAction()] : [];

        $undo = TaskProjectChoice::query()->undoable()->latest('id')->get()->map(
            static fn (TaskProjectChoice $choice): PageActionData => self::undoOf(
                $choice,
                trans_choice('tasks.old_tasks.undo_of', $choice->taskCount()),
            ),
        );

        return [...$choose, ...$undo->values()->all()];
    }

    /**
     * Takes back the projects of one choice.
     */
    private static function undoOf(TaskProjectChoice $choice, string $label): PageActionData
    {
        return PageActionData::ofCommand($label, UndoTaskProjectsCommand::class, $choice->id, []);
    }

    /**
     * Whether the page shows the tasks of every holder and every project.
     */
    private function showsAll(): bool
    {
        return $this->shownHolder()->isEmpty() && $this->shownProject()->isEmpty();
    }

    /**
     * Opens the dialog that chooses the projects of older tasks.
     */
    private static function chooseProjectsAction(): PageActionData
    {
        return PageActionData::dialog(
            __('tasks.old_tasks.choose'),
            DialogReferenceData::to(ChooseTaskProjectsDialog::class),
        );
    }

    /**
     * How many older tasks can get a project, and what was chosen in the last days with the way to undo it.
     *
     * @return list<ReaderLineData>
     */
    private function oldTaskLines(): array
    {
        if (! $this->showsAll()) {
            return [];
        }

        $count = Task::query()->ofUnknownProject()->count();
        $choices = TaskProjectChoice::query()->undoable()->latest('id')->get();

        $waiting = $count === 0 ? [] : [ReaderLineData::withLineAndAction(
            trans_choice('tasks.old_tasks.waiting', $count),
            __('tasks.old_tasks.waiting_line'),
            self::chooseProjectsAction(),
        )];

        return [...$waiting, ...$choices->map($this->choiceLineOf(...))->values()->all()];
    }

    /**
     * How many tasks got a project at once, when and by whom, with Undo.
     */
    private function choiceLineOf(TaskProjectChoice $choice): ReaderLineData
    {
        $line = implode(' · ', [$this->names->nameOf($choice->actor_id), $choice->created_at?->ago()]);

        return ReaderLineData::withLineAndAction(
            trans_choice('tasks.old_tasks.chosen', $choice->taskCount()),
            $line,
            self::undoOf($choice, __('tasks.old_tasks.undo')),
        );
    }
}
