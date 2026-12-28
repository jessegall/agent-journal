<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Attributes\Dialog;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Projects\Dto\ProjectName;
use Domain\Tags\Attributes\TakesTags;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Data\TaskListItemData;
use Domain\Tasks\Data\TaskReaderData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Dto\TaskHold;
use Domain\Tasks\Dto\TaskLogView;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskHolderChanged;
use Domain\Tasks\Events\TaskRead;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Http\Dialogs\ChooseTaskProjectsDialog;
use Domain\Tasks\Http\Dialogs\GiveTaskDialog;
use Domain\Tasks\Http\Dialogs\MoveTaskDialog;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Domain\Tasks\Models\Concerns\Api\TaskRelationApi;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskProjectReader;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;
use ValueError;

/**
 * One unit of work: the root of the Tasks domain.
 *
 * @implements ApiRecordProvider<TaskResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property ClearableOption<string> $brief
 * @property TaskStatus $status
 * @property ClearableOption<string> $outcome
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $priority
 * @property ClearableOption<int> $complexity
 * @property ClearableOption<string> $holder_actor_id
 * @property ClearableOption<string> $started_at
 * @property ClearableOption<string> $project_id
 * @property int $project_changes
 * @property ClearableOption<string> $giver_actor_id
 * @property int $holder_revision
 * @property TaskStart $start
 * @property TaskHolding $holding
 * @property TaskPlace $place
 * @property ClearableOption<string> $brief_actor_id
 * @property-read Models\Actor|null $holder
 * @property-read Collection<int, TaskLog> $importantLogs
 * @property-read int|null $important_logs_count
 * @property-read TaskLog|null $lastLog
 * @property-read Collection<int, TaskLog> $logs
 * @property-read int|null $logs_count
 * @property-read Collection<int, TaskLog> $logsInOrder
 * @property-read int|null $logs_in_order_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> asListed()
 * @method static \App\Engine\Domains\ModelQuery<static> comingFrom(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forAnyone()
 * @method static \App\Engine\Domains\ModelQuery<static> forPanelList()
 * @method static \App\Engine\Domains\ModelQuery<static> forWorkLine()
 * @method static \App\Engine\Domains\ModelQuery<static> free()
 * @method static \App\Engine\Domains\ModelQuery<static> heldBy(string ...$actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> heldByAnyOf(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holderIds()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChangedFirst(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> lowestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> namedByAny(list<string> $names)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedOrHoldingWords(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> needingHolder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> nextFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> notLost()
 * @method static \App\Engine\Domains\ModelQuery<static> notOfOtherProjects(\App\Engine\Options\Option<string> $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofNoProject()
 * @method static \App\Engine\Domains\ModelQuery<static> ofOtherProjects(\App\Engine\Options\Option<string> $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofUnknownProject()
 * @method static \App\Engine\Domains\ModelQuery<static> partsHoldingWords(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> startedLastFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> starting(\Domain\Tasks\Enums\TaskStart $start)
 * @method static \App\Engine\Domains\ModelQuery<static> titledFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withProject()
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Tasks\Enums\TaskStatus ...$statuses)
 * @method static \App\Engine\Domains\ModelQuery<static> workableIn(\App\Engine\Options\Option<string> $projectId)
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('tasks')]
#[SequenceNumber('number')]
#[ReloadSignal(TaskRecordEvent::class)]
#[ListedByOwner('holder_actor_id', isPassedDown: false)]
#[Searchable('title', 'brief', 'outcome', 'logs.text')]
#[TakesTags('tasks.index', 'tasks.title', 'tasks.landing.count')]
#[Mentionable(['task'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
#[Dialog(NewTaskDialog::class, GiveTaskDialog::class, MoveTaskDialog::class, ChooseTaskProjectsDialog::class)]
#[WithoutPolicy('TaskAccess decides on the locked task, as who has a task may change while a command waits.')]
final class Task extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ApiRecordProvider,
    ListedRecord,
    ReadableRecord,
    SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords {
        holdingWordsIn as protected partsHoldingWords;
        namedFirst as protected titledFirst;
    }
    use TaskRelationApi;

    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TaskStatus::Open,
        'priority' => TaskPriority::Normal->value,
        'holding' => TaskHolding::Anyone,
        'holder_revision' => 1,
        'start' => TaskStart::ByItself,
        'place' => TaskPlace::Outside,
        'project_changes' => 0,
    ];

    /**
     * The project read for the task, including a known absence.
     *
     * @var Option<ProjectName>
     */
    private Option $selectedProject;

    /**
     * Who starts the task is the journal's own to know.
     *
     * @var list<string>
     */
    protected $hidden = ['start'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'brief' => ClearableOption::class,
            'outcome' => ClearableOption::class,
            'complexity' => ClearableOption::class,
            'holder_actor_id' => ClearableOption::class,
            'holding' => TaskHolding::class,
            'giver_actor_id' => ClearableOption::class,
            'brief_actor_id' => ClearableOption::class,
            'holder_revision' => 'integer',
            'started_at' => ClearableOption::class,
            'start' => TaskStart::class,
            'project_id' => ClearableOption::class,
            'place' => TaskPlace::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new open task with the next task number, for its holder or for anyone.
     *
     * @param  Actor  $actor  who makes it
     * @param  Option<Actor>  $holder  who has it; none for anyone
     * @param  Option<string>  $projectId  the project it is for; none for a task outside every project
     * @param  CreateTaskData  $data
     * @return self
     */
    public static function create(Actor $actor, Option $holder, Option $projectId, CreateTaskData $data): self
    {
        $task = new self();

        $task->setActor($actor);
        $task->leaveWith($holder);

        $task->fillFromData($data);

        $task->setProject($projectId);

        $task->save();

        $task->raise(new TaskCreated($task->id, $task->number, $task->projectIds()));

        return $task;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the task by the given values and reports whether it just ended. A new brief keeps who wrote it.
     *
     * @param  UpdateTaskData  $data
     * @param  Option<Actor>  $writer  who changes it; none when the journal does
     * @param  Option<TaskHold>  $hold  why another domain holds the change back
     * @return bool
     */
    public function updateWith(
        UpdateTaskData $data,
        Option $writer = new None(),
        Option $hold = new None(),
    ): bool {
        self::assertNotHeldBack($hold);

        $hadEnded = $this->hasEnded();

        $this->fillFromData($data, $this->changedValueOf(...));

        if ($this->isDirty('brief')) {
            $this->brief_actor_id = $writer->map(static fn (Actor $by): string => $by->actorId());
        }

        $this->saveChange();

        return $this->hasEnded() && ! $hadEnded;
    }

    /**
     * Records the transition that ended this task and the chats linked to it at that time.
     *
     * @param  EventOrigin  $origin
     * @param  list<string>  $inboxIds
     */
    public function recordEnd(EventOrigin $origin, array $inboxIds): void
    {
        $this->raise(new TaskEnded($this->id, $this->holder_actor_id, $this->status, $inboxIds, $origin));
    }

    /**
     * Gives the task to the actor, or leaves it to anyone. One that was worked on is open again for its new holder; a
     * blocked one stays blocked, and so needs a holder.
     *
     * @param  Option<Actor>  $holder
     * @param  Option<Actor>  $giver  who gives it; none when the journal does
     * @return Option<string> the previous holder
     */
    public function handTo(Option $holder, Option $giver = new None()): Option
    {
        $this->assertCanGoTo($holder);

        $previousHolderId = $this->holder_actor_id;

        $this->stopWork();

        $this->start = TaskStart::ByItself;
        $this->holder_revision += 1;

        $this->giver_actor_id = $giver->map(static fn (Actor $from): string => $from->actorId());

        $this->leaveWith($holder);

        $this->saveChange();

        $this->raise(new TaskHolderChanged($this->id, $previousHolderId));

        return $previousHolderId;
    }

    /**
     * Chooses whether the journal starts the task by itself. Only an open task still has to start; giving it to somebody
     * or starting it ends the choice.
     */
    public function chooseStart(TaskStart $start): void
    {
        if ($this->status->isNot(TaskStatus::Open) || $this->start->is($start)) {
            return;
        }

        $this->start = $start;

        $this->saveChange();
    }

    /**
     * Moves the task to the project, or outside every project. One that was worked on is open again, as the work would go on
     * in the wrong folder; moving it to where it is changes nothing.
     *
     * @param  Option<string>  $projectId
     * @return bool whether the project placement changed
     */
    public function moveTo(Option $projectId): bool
    {
        $isThere = $this->project_id->isSameAs($projectId);

        if ($isThere && $this->place->isNot(TaskPlace::Unknown)) {
            return false;
        }

        if (! $isThere) {
            $this->stopWork();
        }

        $this->putIn($projectId);

        return true;
    }

    /**
     * Writes down which project the task belongs to; work on it goes on as it was.
     *
     * @param  Option<string>  $projectId  none for a task outside every project
     */
    public function chooseProject(Option $projectId): void
    {
        $this->putIn($projectId);
    }

    /**
     * Leaves the task without a chosen project again, as before the user chose one.
     */
    public function forgetProject(): void
    {
        $leftIds = $this->projectIds();

        $this->project_id->clear();

        $this->place = TaskPlace::Unknown;
        $this->project_changes += 1;

        unset($this->selectedProject);

        $this->saveChange($leftIds);
    }

    /**
     * Leaves the task without anyone, as who had it is gone; only a user can then give it to somebody.
     */
    public function loseHolder(): void
    {
        $this->holder_actor_id->clear();

        $this->holding = TaskHolding::Lost;
        $this->holder_revision += 1;

        $this->saveChange();
    }

    /**
     * Removes the task; its log goes with it through its cascading key.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new TaskDeleted($this->id, $this->number, $this->projectIds(), $this->holder_actor_id));

        return $deleted;
    }

    /**
     * Adds a line to the task's log, written by the actor.
     */
    public function addLog(Actor $actor, CreateTaskLogData $data): TaskLog
    {
        return $this->createLog($actor, $data);
    }

    /**
     * Records that the actor read the task whole.
     */
    public function read(Actor $actor): void
    {
        $this->raise(new TaskRead($this->id, $actor->actorId()));
    }

    /**
     * Supplies the project from a batch read, if the task has one.
     *
     * @param  Option<ProjectName>  $project
     */
    public function withProjectName(Option $project): void
    {
        $this->selectedProject = $project;
    }

    // ----------[ Relations ]----------

    /**
     * The actor that has the task.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class, 'holder_actor_id');
    }

    /**
     * The task's log lines.
     *
     * @return HasMany<TaskLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(TaskLog::class);
    }

    /**
     * The task's log lines, the oldest first.
     *
     * @return HasMany<TaskLog, $this>
     */
    public function logsInOrder(): HasMany
    {
        return $this->logs()->inOrder();
    }

    /**
     * The lines of its log that are important.
     *
     * @return HasMany<TaskLog, $this>
     */
    public function importantLogs(): HasMany
    {
        return $this->logs()->important();
    }

    /**
     * The lines of the task's log a page shows, the newest first.
     *
     * @param  TaskLogView  $view
     * @return HasMany<TaskLog, $this>
     */
    public function logsShownIn(TaskLogView $view): HasMany
    {
        return $this->logs()->shownIn($view);
    }

    /**
     * The task's newest log line.
     *
     * @return HasOne<TaskLog, $this>
     */
    public function lastLog(): HasOne
    {
        return $this->hasOne(TaskLog::class)->latestOfMany('number');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor has the task.
     */
    public function isHeldBy(Actor $actor): bool
    {
        return $this->holder_actor_id->select($actor->actorId())->isDefined();
    }

    /**
     * Whether the task is with the one it would go to; one that needs somebody is with no one yet.
     *
     * @param  Option<Actor>  $holder
     * @return bool
     */
    public function isWith(Option $holder): bool
    {
        return $holder->map($this->isHeldBy(...))->getOrElse($this->isForAnyone());
    }

    /**
     * Whether nobody has the task and anyone may take it; a task that lost who had it is for nobody.
     */
    public function isForAnyone(): bool
    {
        return $this->holding->is(TaskHolding::Anyone);
    }

    /**
     * Whether nobody works on the task yet, though it has a holder that may.
     */
    public function waitsToBegin(): bool
    {
        return $this->status->is(TaskStatus::Open) && $this->holder_actor_id->isDefined();
    }

    /**
     * Whether the actor made the task.
     */
    public function isMadeBy(Actor $actor): bool
    {
        return $this->actor_id === $actor->actorId();
    }

    /**
     * Whether the actor wrote the brief as it stands: who changed it last, or else who made the task.
     */
    public function isBriefedBy(string $actorId): bool
    {
        return $this->brief_actor_id->getOrElse($this->actor_id) === $actorId;
    }

    /**
     * Whether the values start a task nobody has, which takes it.
     */
    public function isTakenWith(UpdateTaskData $data): bool
    {
        return $this->holder_actor_id->isEmpty() && $data->status === TaskStatus::Started;
    }

    /**
     * Whether the values start the task, which was not started.
     */
    public function isStartedWith(UpdateTaskData $data): bool
    {
        return $data->status === TaskStatus::Started && $this->status->isNot(TaskStatus::Started);
    }

    /**
     * Whether the values mark the task done, which had not ended.
     */
    public function isCompletedWith(UpdateTaskData $data): bool
    {
        return $data->status === TaskStatus::Completed && ! $this->hasEnded();
    }

    /**
     * Whether the task has ended, completed or cancelled.
     */
    public function hasEnded(): bool
    {
        return $this->status->isEnded();
    }

    // ----------[ Getters ]----------

    /**
     * Who has the task, then those who wrote in its log.
     *
     * @return list<string>
     */
    public function workerIds(): array
    {
        $writerIds = $this->logs()->distinct()->pluck('actor_id')->map(strval(...))->all();

        return array_values(array_unique([...$this->holder_actor_id, ...$writerIds]));
    }

    /**
     * The name of who has the task, or that anyone may take it, or that it needs somebody.
     */
    public function holderName(): string
    {
        if ($this->holding->is(TaskHolding::Lost)) {
            return __('tasks.holder.needed');
        }

        return Option::fromValue($this->holder)
            ->map(static fn (Models\Actor $holder): string => $holder->name())
            ->getOrElse(__('tasks.holder.anyone'));
    }

    /**
     * The number of the task, behind the letters of its project when it has one: AJ-164.
     */
    public function label(): string
    {
        return $this->findProjectName()
            ->map(fn (ProjectName $project): string => "{$project->shortName}-{$this->number}")
            ->getOrElse((string) $this->number);
    }

    /**
     * The name of the project the task is for, that it has none, or that nobody chose it yet.
     */
    public function projectName(): string
    {
        if ($this->place->is(TaskPlace::Unknown)) {
            return __('tasks.project.unknown');
        }

        return $this->findProjectName()
            ->map(static fn (ProjectName $project): string => $project->name)
            ->getOrElse(__('tasks.project.none'));
    }

    /**
     * The names of the task's current project, if it exists.
     *
     * @return Option<ProjectName>
     */
    public function findProjectName(): Option
    {
        if (! isset($this->selectedProject)) {
            $projects = Container::getInstance()->make(TaskProjectReader::class);

            $this->selectedProject = $this->project_id->flatMap($projects->findName(...));
        }

        return $this->selectedProject;
    }

    /**
     * The task as an agent reads it: its number, its title and its id.
     */
    public function nameForAgents(): string
    {
        return __('tasks.prompts.task', [
            'id' => $this->id,
            'number' => $this->number,
            'title' => $this->title,
        ]);
    }

    /**
     * Its status, with its priority when that is not the normal one.
     */
    public function standing(): string
    {
        $priority = TaskPriority::nearestTo($this->priority);

        if ($priority->is(TaskPriority::Normal) || $this->hasEnded()) {
            return $this->status->label();
        }

        return implode(' · ', [$this->status->label(), $priority->label()]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'tasks.show', "{$this->label()} {$this->title}")->withLine($this->status->label());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('tasks.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('tasks.addressed_record.open_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TaskResource
    {
        return TaskResource::from($this);
    }

    /**
     * When the task last changed or got a line in its log.
     */
    public function lastChangeAt(): Carbon
    {
        $changes = array_filter([$this->updated_at, $this->lastLog?->created_at]);

        if ($changes === []) {
            throw new ValueError('A task needs a timestamp for its last change.');
        }

        return max($changes);
    }

    /**
     * The task with its brief, its outcome once it has one, and its log in order.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return TaskReaderData::from($this);
    }

    /**
     * The task as an item of the tasks list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return TaskListItemData::from($this);
    }

    /**
     * The task's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return TaskActionsData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a task that has ended, as there is nothing left to do on it.
     */
    public function assertNotEnded(): void
    {
        $this->assertCanChangeTo(TaskStatus::Started);
    }

    /**
     * Refuses any move except reopening when the task has ended, and work on a task nobody has.
     */
    private function assertCanChangeTo(TaskStatus $status): void
    {
        if ($this->holder_actor_id->isEmpty() && $status->isInHand()) {
            throw TaskRefused::untaken($this);
        }

        if ($this->isChangedAfterEnd($status)) {
            throw TaskRefused::ended($this->number, $status->value);
        }
    }

    /**
     * Refuses a change another domain holds back, with its reason.
     *
     * @param  Option<TaskHold>  $hold
     */
    private static function assertNotHeldBack(Option $hold = new None()): void
    {
        foreach ($hold as $reason) {
            throw TaskRefused::heldBack($reason);
        }
    }

    /**
     * Asserts that the task may go to the holder: a blocked one always keeps somebody.
     *
     * @param  Option<Actor>  $holder
     */
    private function assertCanGoTo(Option $holder = new None()): void
    {
        if ($holder->isEmpty() && $this->status->is(TaskStatus::Blocked)) {
            throw TaskRefused::blocked($this->number);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Puts a task somebody works on back to open.
     */
    private function stopWork(): void
    {
        if ($this->status->isWorkedOn()) {
            $this->status = TaskStatus::Open;
        }
    }

    /**
     * Sets who has the task; none leaves it to anyone.
     *
     * @param  Option<Actor>  $holder
     */
    private function leaveWith(Option $holder): void
    {
        $this->setHolder($holder);

        $this->holding = $holder->isDefined() ? TaskHolding::Held : TaskHolding::Anyone;
    }

    /**
     * Sets the project of the task; none puts it outside every project.
     *
     * @param  Option<string>  $projectId
     */
    private function setProject(Option $projectId): void
    {
        $this->project_id = $projectId->getOrElse(null);
        $this->place = $projectId->isDefined() ? TaskPlace::Project : TaskPlace::Outside;
    }

    /**
     * Writes down the project of the task, which is known from then on.
     *
     * @param  Option<string>  $projectId
     */
    private function putIn(Option $projectId): void
    {
        $leftIds = $this->projectIds();

        $this->setProject($projectId);

        $this->project_changes += 1;

        unset($this->selectedProject);

        $this->saveChange($leftIds);
    }

    /**
     * Saves the task and says that it changed.
     *
     * @param  list<string>  $leftIds  the project it was moved out of
     */
    private function saveChange(array $leftIds = []): void
    {
        $this->save();

        $projectIds = array_values(array_unique([...$this->projectIds(), ...$leftIds]));

        $this->raise(new TaskUpdated($this->id, $this->status, $projectIds, $this->holder_actor_id));
    }

    /**
     * The project of the task; empty for one outside every project.
     *
     * @return list<string>
     */
    private function projectIds(): array
    {
        return [...$this->project_id];
    }

    /**
     * The value the task takes for a given one: a new status when the task can change to it, which lets go of the outcome
     * of the one before, and an outcome only while its status has one.
     */
    private function changedValueOf(mixed $value, string $property): mixed
    {
        if ($value instanceof TaskStatus) {
            $this->assertCanChangeTo($value);

            if ($value->is(TaskStatus::Started) && $this->status->isNot(TaskStatus::Started)) {
                $this->started_at = now();
                $this->start = TaskStart::ByItself;
            }

            if ($value->isNot($this->status)) {
                $this->outcome->clear();
            }

            $this->status = $value;
        }

        if ($this->isOutcomeTooEarly($property)) {
            return $this->outcome;
        }

        return $value;
    }

    /**
     * Whether the property is the outcome and the task has a status without one.
     */
    private function isOutcomeTooEarly(string $property): bool
    {
        return $property === 'outcome' && ! $this->status->hasOutcome();
    }

    /**
     * Whether the task has ended and moves to another status than open.
     */
    private function isChangedAfterEnd(TaskStatus $status): bool
    {
        return $this->status->isEnded() && $status->isNot(TaskStatus::Open);
    }

    /**
     * The number the words name a task by: 164, #164 or task 164.
     *
     * @param  string  $words
     * @return Option<int>
     */
    private static function numberNamedBy(string $words): Option
    {
        $isNumber = preg_match('/^(?:task\s+)?#?(\d{1,9})$/i', trim($words), $found) === 1;

        return Option::fromValue($isNumber ? (int) $found[1] : null);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the tasks to those that hold the words, and the one whose number they name.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $attributes
     * @param  string  $words
     */
    #[Scope]
    protected function namedOrHoldingWords(Builder $query, array $attributes, string $words): void
    {
        $scopes = ['partsHoldingWords' => [$attributes, $words]];

        $query->where(static fn (Builder $holding) => $holding->scopes($scopes));

        foreach (self::numberNamedBy($words) as $number) {
            $query->orWhere('number', $number);
        }
    }

    /**
     * Keeps the tasks one of the actors made or gave to who has them.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function comingFrom(Builder $query, array $actorIds): void
    {
        $query->where(static fn (Builder $coming): Builder => $coming
            ->whereIn('actor_id', $actorIds)
            ->orWhereIn('giver_actor_id', $actorIds));
    }

    /**
     * Keeps the tasks one of the actors has.
     *
     * @param  Builder<self>  $query
     * @param  string  ...$actorIds
     */
    #[Scope]
    protected function heldBy(Builder $query, string ...$actorIds): void
    {
        $query->whereIn('holder_actor_id', $actorIds);
    }

    /**
     * Loads the holder and the project of the tasks, the newest number first, as every list shows them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function asListed(Builder $query): void
    {
        $query->with('holder')->withProject()->newestNumberFirst();
    }

    /**
     * Loads the project contracts for the selected tasks together.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function withProject(Builder $query): void
    {
        $projects = Container::getInstance()->make(TaskProjectReader::class);

        $query->afterQuery($projects->load(...));
    }

    /**
     * Keeps the tasks one of the actors in the list has, for a page whose address names them.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function heldByAnyOf(Builder $query, array $actorIds): void
    {
        $query->scopes(['heldBy' => $actorIds]);
    }

    /**
     * Keeps the unfinished tasks whose holder is gone, which only a user gives to somebody.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function needingHolder(Builder $query): void
    {
        $query->notEnded()->where('holding', TaskHolding::Lost);
    }

    /**
     * Leaves out the tasks whose holder is gone.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notLost(Builder $query): void
    {
        $query->where('holding', '!=', TaskHolding::Lost);
    }

    /**
     * Keeps the tasks left to anyone, which still wait for somebody to start them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forAnyone(Builder $query): void
    {
        $query->where('holding', TaskHolding::Anyone);
    }

    /**
     * Keeps the tasks that start that way.
     *
     * @param  Builder<self>  $query
     * @param  TaskStart  $start
     */
    #[Scope]
    protected function starting(Builder $query, TaskStart $start): void
    {
        $query->where('start', $start);
    }

    /**
     * Keeps the tasks of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function ofProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Keeps the tasks an agent that works in the project can go on with there: those of the project, and those put outside
     * every project on purpose.
     *
     * @param  Builder<self>  $query
     * @param  Option<string>  $projectId  the project the agent works in; none while it works in none
     */
    #[Scope]
    protected function workableIn(Builder $query, Option $projectId): void
    {
        $query->where(static fn (Builder $tasks): Builder => $tasks
            ->where('place', TaskPlace::Outside)
            ->orWhereIn('project_id', [...$projectId]));
    }

    /**
     * Keeps the tasks of another project than the one the agent works in.
     *
     * @param  Builder<self>  $query
     * @param  Option<string>  $projectId  the project the agent works in; none while it works in none
     */
    #[Scope]
    protected function ofOtherProjects(Builder $query, Option $projectId): void
    {
        $query->whereNotNull('project_id')->whereNotIn('project_id', [...$projectId]);
    }

    /**
     * Leaves out the tasks of another project than the one the agent works in.
     *
     * @param  Builder<self>  $query
     * @param  Option<string>  $projectId  the project the agent works in; none while it works in none
     */
    #[Scope]
    protected function notOfOtherProjects(Builder $query, Option $projectId): void
    {
        $query->where(static fn (Builder $tasks): Builder => $tasks
            ->whereNull('project_id')
            ->orWhereIn('project_id', [...$projectId]));
    }

    /**
     * Keeps the tasks whose title holds the words, and the one whose number they name.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function containingWords(Builder $query, string $words): void
    {
        $query->holdingWordsIn([self::WORDS_COLUMN], $words);
    }

    /**
     * Keeps the tasks that hold the words in one of the attributes, and the one whose number they name.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $attributes
     * @param  string  $words
     */
    #[Scope]
    protected function holdingWordsIn(Builder $query, array $attributes, string $words): void
    {
        $query->where(static fn (Builder $tasks): Builder => $tasks->namedOrHoldingWords($attributes, $words));
    }

    /**
     * Puts the task whose number the words name first, then those whose title holds them.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function namedFirst(Builder $query, string $words): void
    {
        foreach (self::numberNamedBy($words) as $number) {
            $query->orderByRaw('case when number = ? then 0 else 1 end', [$number]);
        }

        $query->scopes(['titledFirst' => [$words]]);
    }

    /**
     * Keeps the tasks put outside every project on purpose.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofNoProject(Builder $query): void
    {
        $query->where('place', TaskPlace::Outside);
    }

    /**
     * Keeps the tasks nobody chose the project of yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofUnknownProject(Builder $query): void
    {
        $query->where('place', TaskPlace::Unknown);
    }

    /**
     * Gives each holder of the tasks once.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holderIds(Builder $query): void
    {
        $query->whereNotNull('holder_actor_id')->select('holder_actor_id')->distinct();
    }

    /**
     * Keeps the tasks an agent may take: open ones nobody has, not those that lost who had them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function free(Builder $query): void
    {
        $query->forAnyone()->where('status', TaskStatus::Open);
    }

    /**
     * Keeps the tasks that have not ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->whereNotIn('status', TaskStatus::endedCases());
    }

    /**
     * Keeps the tasks that have ended, completed or cancelled.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->whereIn('status', TaskStatus::endedCases());
    }

    /**
     * Keeps the tasks one of the names stands for, each the id of a task or its number.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $names
     */
    #[Scope]
    protected function namedByAny(Builder $query, array $names): void
    {
        $numbers = array_filter($names, ctype_digit(...));

        $query->where(static fn (Builder $tasks): Builder => $tasks
            ->whereIn('id', array_diff($names, $numbers))
            ->orWhereIn('number', $numbers));
    }

    /**
     * Keeps the tasks in one of the statuses.
     *
     * @param  Builder<self>  $query
     * @param  TaskStatus  ...$statuses
     */
    #[Scope]
    protected function withStatuses(Builder $query, TaskStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /**
     * Orders the tasks by number, lowest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lowestNumberFirst(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * In the order they are to be done: the highest priority first, then the lowest number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function nextFirst(Builder $query): void
    {
        $query->orderByDesc('priority')->orderBy('number');
    }

    /**
     * Keeps the few tasks changed last, the last first.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function lastChangedFirst(Builder $query, int $count): void
    {
        $query->latest('updated_at')->limit($count);
    }

    /**
     * Gives the tasks with only what the line of a task in work shows, and in holder_wrote_at when its holder last wrote
     * on it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forWorkLine(Builder $query): void
    {
        $query
            ->select(['id', 'number', 'title', 'holder_actor_id', 'started_at', 'created_at'])
            ->withMax([
                'logs as holder_wrote_at' => static fn (Builder $logs) => $logs
                    ->whereColumn('task_logs.actor_id', 'tasks.holder_actor_id'),
            ], 'created_at')
            ->withCasts(['holder_wrote_at' => 'datetime']);
    }

    /**
     * Keeps the tasks being worked on, the one started last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startedLastFirst(Builder $query): void
    {
        $query->where('status', TaskStatus::Started)->orderByRaw('started_at desc nulls last')->orderByDesc('number');
    }

    /**
     * Gives the tasks with only what an item of a list shows, in the order of a list: the open ones by their priority and
     * then their number, any other by its last change or log line, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPanelList(Builder $query): void
    {
        $query
            ->select(['id', 'number', 'title', 'status', 'priority', 'holder_actor_id', 'holding'])
            ->selectRaw(<<<'SQL'
                greatest(
                    updated_at,
                    (select max(task_logs.created_at) from task_logs where task_logs.task_id = tasks.id)
                ) as last_change_at
                SQL)
            ->orderByRaw('case when status = ? then -priority end', [TaskStatus::Open->value])
            ->orderByRaw('case when status = ? then number end', [TaskStatus::Open->value])
            ->orderByDesc('last_change_at');
    }
}
