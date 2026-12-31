<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Layouts;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ListBadgeData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Filters\ListFilterGroup;
use App\Http\Layouts\ListPageLayout;
use App\Http\Support\RecordBadgeReader;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskLogEvent;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Domain\Tasks\Http\Dialogs\NewTaskForHolderDialog;
use Domain\Tasks\Http\Dialogs\NewTaskOfProjectDialog;
use Domain\Tasks\Http\Filters\TaskListFilter;
use Domain\Tasks\Http\UnknownProjectReader;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Domain\Tasks\Support\TaskChoiceReader;
use Domain\Tasks\Support\TaskPriorityReader;
use Domain\Tasks\Support\TaskProjectReader;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Support\TaskUserNeeds;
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
#[ReadsWholeTable(
    'the tasks done last, on the first page of Tasks: an index on the time would be written at every change',
    ['tasks'],
)]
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

    #[Hidden, FromContainer(TaskChoiceReader::class)]
    public TaskChoiceReader $choices;

    #[Hidden, FromContainer(ActorNameReader::class)]
    public ActorNameReader $names;

    #[Hidden, FromContainer(TaskProjectReader::class)]
    public TaskProjectReader $projectNames;

    #[Hidden, FromContainer(TaskPriorityReader::class)]
    public TaskPriorityReader $priorities;

    #[Hidden, FromContainer(UnknownProjectReader::class)]
    public UnknownProjectReader $unknownProjects;

    #[Hidden, FromContainer(TaskUserNeeds::class)]
    public TaskUserNeeds $userNeeds;

    #[Hidden, FromContainer(RecordBadgeReader::class)]
    public RecordBadgeReader $badges;

    /**
     * The first started tasks with their last log line, once they were read.
     *
     * @var Collection<int, Task>
     */
    private Collection $fetchedStarted;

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
        return new ListQuery(Task::query()->asListed()->withDecidedPriorities());
    }

    /**
     * {@inheritDoc}
     *
     * The badges of all the tasks of the page are read together.
     */
    #[Override]
    final protected function itemsOf(array $records): array
    {
        $ids = array_map(static fn (Task $task): string => $task->id, $records);
        $badges = $this->badges->badgesOf(Task::class, $ids);

        return array_map(self::badged(?, $badges), parent::itemsOf($records));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [...parent::resultReloadSignals(), ...$this->badges->reloadSignals(Task::class)];
    }

    /**
     * The item with the badges of its task beside its facts.
     *
     * @param  ListPageItemData  $item
     * @param  array<string, list<ListBadgeData>>  $badges
     * @return ListPageItemData
     */
    private static function badged(ListPageItemData $item, array $badges): ListPageItemData
    {
        foreach ($item->facts as $facts) {
            return $item->withFacts($facts->withBadges($badges[$item->key]));
        }

        return $item;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function statusType(): Option
    {
        return new Some(TaskStatus::class);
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
     * Who has one of the tasks, each once and however many there are.
     *
     * @param  ModelQuery<Task>  $tasks
     * @return list<string>
     */
    private function holderIdsOf(ModelQuery $tasks): array
    {
        $holders = $tasks->holderIds()->reorder('holder_actor_id')->toBase()->lazy(QueryLimit::RECORD_LIMIT);

        return $holders->pluck('holder_actor_id')->collect()->values()->all();
    }

    /**
     * All, the user, anyone, those that need somebody, and each other that has a task.
     *
     * @return array<string, string>
     */
    private function holderChoices(): array
    {
        $holderIds = $this->holderIdsOf($this->scoped(Task::query()));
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
            self::ALL => null,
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
            self::ALL => null,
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
        return PageNoticeData::of(Icon::Todos, __('tasks.empty_notice.title'), __('tasks.empty_notice.text'));
    }

    /**
     * The primary action: a new task.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = $this->newTaskAction();

        $menuActions = $this->showsAll() ? $this->unknownProjects->actions() : [];

        if ($menuActions === []) {
            return PageActionSetData::withPrimary($primary);
        }

        return PageActionSetData::withMenu($primary, $menuActions);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function exampleActions(): PageActionSetData
    {
        return PageActionSetData::withPrimary($this->newTaskAction());
    }

    /**
     * The action that opens the dialog of a new task.
     */
    private function newTaskAction(): PageActionData
    {
        return PageActionData::draft(__('tasks.actions.label'), $this->newTaskDialog());
    }

    /**
     * Writing a task, on the landing page.
     */
    #[Override]
    final protected function ways(): array
    {
        $dialog = $this->newTaskDialog();

        $way = WayData::dialog(Icon::Todos, $dialog, __('tasks.landing.write.label'), __('tasks.landing.write.line'));

        return [$way];
    }

    /**
     * {@inheritDoc}
     *
     * A share changes only the line of a chosen chat, which counts what is shared with its agent.
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        if ($this->chosenOwners()->isDefined()) {
            return parent::landingReloadSignals();
        }

        return [TaskRecordEvent::class];
    }

    /**
     * {@inheritDoc}
     *
     * The last line of a log changes only the tasks that show it, those that were started.
     */
    #[Override]
    final protected function landingReloadEvents(): array
    {
        if ($this->chosenOwners()->isDefined()) {
            return parent::landingReloadEvents();
        }

        $started = $this->startedWithLastLog()
            ->map(static fn (Task $task): RecordReference => RecordReference::to(Task::class, $task->id))
            ->values()
            ->all();

        return [...parent::landingReloadEvents(), ...DataResolver::broadcastNamesAt([TaskLogEvent::class], $started)];
    }

    /**
     * How many tasks are worked on, wait to be tried, are blocked and are open.
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $lines = [
            'tasks.landing.line.started' => TaskStatus::Started,
            'tasks.landing.line.testing' => TaskStatus::Testing,
            'tasks.landing.line.blocked' => TaskStatus::Blocked,
            'tasks.landing.line.open' => TaskStatus::Open,
        ];

        $totals = $this->scoped(Task::query())
            ->withStatuses(...array_values($lines))
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];

        foreach ($lines as $line => $status) {
            $counts[] = __($line, ['count' => $totals->get($status->value, 0)]);
        }

        return new Some(implode(' · ', $counts));
    }

    /**
     * What needs somebody, what waits for you, what is worked on now, what comes next and what was finished last.
     */
    #[Override]
    final protected function landingSections(): array
    {
        $needingUser = $this->scoped(Task::query())->needingUser($this->userNeeds->viewerId())->notLost();
        $waitingTotal = $needingUser->count();
        $waiting = $this->priorities->mostUrgentFirst($needingUser->nextFirst()->limit(self::LANDING_MAXIMUM)->get());
        $working = $this->startedWithLastLog();
        $next = $this->firstWith(TaskStatus::Open);

        $finished = $this->scoped(Task::query())
            ->withStatuses(TaskStatus::Completed)
            ->lastChangedFirst(self::LANDING_MAXIMUM)
            ->get();

        $inNeed = $this->scoped(Task::query())->needingHolder();
        $needingTotal = $inNeed->count();
        $needing = $this->priorities->mostUrgentFirst($inNeed->nextFirst()->limit(self::LANDING_MAXIMUM)->get());

        $tasks = new Collection([...$waiting, ...$working, ...$next, ...$finished, ...$needing]);

        $this->projectNames->load($tasks);
        $this->priorities->load($tasks);

        $needingLines = $needing->map(self::stateLineOf(...))->values()->all();
        $waitingLines = $waiting->map(self::stateLineOf(...))->values()->all();
        $workingLines = $working->map(self::workLineOf(...))->values()->all();
        $nextLines = $next->map(self::stateLineOf(...))->values()->all();
        $finishedLines = $finished->map(self::resultLineOf(...))->values()->all();

        $startedTotal = $this->tasksWith(TaskStatus::Started)->count();
        $openTotal = $this->tasksWith(TaskStatus::Open)->count();

        return [
            ReaderSectionData::from([
                'title' => __('tasks.old_tasks.section'),
                'lines' => $this->showsAll() ? $this->unknownProjects->lines() : [],
            ]),
            ReaderSectionData::withTotal(__('tasks.landing.needs_holder'), $needingLines, $needingTotal),
            ReaderSectionData::withTotal(
                __('tasks.landing.waiting'),
                $waitingLines,
                $waitingTotal,
            ),
            ReaderSectionData::withTotal(__('tasks.landing.started'), $workingLines, $startedTotal),
            ReaderSectionData::withTotal(__('tasks.landing.next'), $nextLines, $openTotal),
            ReaderSectionData::from([
                'title' => __('tasks.landing.finished'),
                'lines' => $finishedLines,
            ]),
        ];
    }

    /**
     * The first started tasks with their last log line loaded.
     *
     * @return Collection<int, Task>
     */
    private function startedWithLastLog(): Collection
    {
        return $this->fetchedStarted ??= $this->firstWith(TaskStatus::Started)->load('lastLog');
    }

    /**
     * The dialog of a new task, which starts with the holder or the project whose tasks the page shows.
     */
    private function newTaskDialog(): DialogReferenceData
    {
        foreach ($this->shownHolder() as $holder) {
            return DialogReferenceData::forRecord(NewTaskForHolderDialog::class, $holder);
        }

        foreach ($this->shownProject() as $project) {
            return DialogReferenceData::forRecord(NewTaskOfProjectDialog::class, $project);
        }

        return DialogReferenceData::to(NewTaskDialog::class);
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
        $tasks = $this->tasksWith(...$statuses)->nextFirst()->limit(self::LANDING_MAXIMUM)->get();

        return $this->priorities->mostUrgentFirst($tasks);
    }

    /**
     * The tasks in one of the statuses that somebody can go on with.
     *
     * @param  TaskStatus  ...$statuses
     * @return Builder<Task>
     */
    private function tasksWith(TaskStatus ...$statuses): Builder
    {
        return $this->scoped(Task::query())->withStatuses(...$statuses)->notLost();
    }

    /**
     * Whether the page shows the tasks of every holder and every project.
     */
    private function showsAll(): bool
    {
        return $this->shownHolder()->isEmpty() && $this->shownProject()->isEmpty();
    }
}
