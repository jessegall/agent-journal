<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Comments\Contracts\HasWorkers;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Data\TaskListItemData;
use Domain\Tasks\Data\TaskReaderData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Dto\TaskLogView;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Events\TaskHolderChanged;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Concerns\Api\TaskRelationApi;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * One unit of work: the root of the Tasks domain.
 *
 * @implements ApiRecordProvider<TaskResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $holder_actor_id
 * @property bool $needs_holder
 * @property int $number
 * @property string $title
 * @property ClearableOption<string> $brief
 * @property TaskStatus $status
 * @property ClearableOption<string> $outcome
 * @property ClearableOption<string> $started_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Models\Actor|null $holder
 * @property-read TaskLog|null $lastLog
 * @property-read Collection<int, TaskLog> $logs
 * @property-read int|null $logs_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> free()
 * @method static \App\Engine\Domains\ModelQuery<static> heldBy(string ...$actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChangedFirst(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> lowestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> notHeldBy(string ...$actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> startedLowestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Tasks\Enums\TaskStatus $statuses)
 *
 * @mixin \Eloquent
 */
#[Table('tasks')]
#[SequenceNumber('number')]
#[ReloadSignal(TaskEvent::class)]
#[Searchable('title', 'brief', 'outcome', 'logs.text')]
#[Mentionable(['task'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
#[TakesComments]
final class Task extends RootModel implements ActionableRecord, AddressedRecord, ApiRecordProvider, HasWorkers, ListedRecord, ReadableRecord, SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use TaskRelationApi;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'title';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TaskStatus::Open,
        'priority' => TaskPriority::Normal->value,
        'needs_holder' => false,
    ];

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
            'needs_holder' => 'boolean',
            'started_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new open task with the next task number, for its holder or for anyone.
     *
     * @param  Actor  $actor  who makes it
     * @param  Option<Actor>  $holder  who has it; none for anyone
     * @param  CreateTaskData  $data
     */
    public static function create(Actor $actor, Option $holder, CreateTaskData $data): self
    {
        $task = new self();

        $task->setActor($actor);
        $task->setHolder($holder);
        $task->fillFromData($data);

        $task->save();

        $task->raise(new TaskCreated($task->id, $task->number));

        return $task;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the task by the given values and raises its update event, and that it ended when it became so.
     */
    public function updateWith(UpdateTaskData $data): void
    {
        $hadEnded = $this->hasEnded();

        $this->fillFromData($data, $this->changedValueOf(...));

        $this->saveChange();

        if ($this->hasEnded() && ! $hadEnded) {
            $this->raise(new TaskEnded($this->id, $this->holder_actor_id));
        }
    }

    /**
     * Gives the task to the actor, or leaves it to anyone. One that was worked on is open again for its new holder; a
     * blocked one stays blocked, and so needs a holder.
     *
     * @param  Option<Actor>  $holder
     */
    public function handTo(Option $holder): void
    {
        if ($holder->isEmpty() && $this->status === TaskStatus::Blocked) {
            throw TaskRefused::blocked($this->number);
        }

        $previousHolderId = $this->holder_actor_id;

        if ($this->status === TaskStatus::Started || $this->status === TaskStatus::Testing) {
            $this->status = TaskStatus::Open;
        }

        $this->needs_holder = false;

        $this->setHolder($holder);

        $this->saveChange();

        $this->raise(new TaskHolderChanged($this->id, $previousHolderId));
    }

    /**
     * Leaves the task without anyone, as who had it is gone; only a user can then give it to somebody.
     */
    public function loseHolder(): void
    {
        $this->holder_actor_id->clear();

        $this->needs_holder = true;

        $this->saveChange();
    }

    /**
     * Removes the task; its log goes with it through its cascading key.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new TaskDeleted($this->id, $this->number, $this->holder_actor_id));

        return $deleted;
    }

    /**
     * Adds a line to the task's log, written by the actor.
     */
    public function addLog(Actor $actor, CreateTaskLogData $data): TaskLog
    {
        return $this->createLog($actor, $data);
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
     */
    public function isWith(Option $holder): bool
    {
        return $holder->map($this->isHeldBy(...))->getOrElse($this->holder_actor_id->isEmpty() && ! $this->needs_holder);
    }

    /**
     * Whether the actor made the task.
     */
    public function isMadeBy(Actor $actor): bool
    {
        return $this->actor_id === $actor->actorId();
    }

    /**
     * Whether the values start a task nobody has, which takes it.
     */
    public function isTakenWith(UpdateTaskData $data): bool
    {
        return $this->holder_actor_id->isEmpty() && $data->status === TaskStatus::Started;
    }

    /**
     * Whether the task has ended, completed or cancelled.
     */
    public function hasEnded(): bool
    {
        return $this->status->isEnded();
    }

    /**
     * Whether any line of its log is important.
     */
    public function hasImportantLogs(): bool
    {
        return $this->logs()->where('is_important', true)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * Who has the task, then those who wrote in its log.
     *
     * @return list<string>
     */
    #[Override]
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
        if ($this->needs_holder) {
            return __('tasks.holder.needed');
        }

        return Option::fromValue($this->holder)
            ->map(static fn (Models\Actor $holder): string => $holder->name())
            ->getOrElse(__('tasks.holder.anyone'));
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

        if ($priority === TaskPriority::Normal || $this->hasEnded()) {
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
        return SearchHit::of($this, 'tasks.show', "#{$this->number} {$this->title}")->withLine($this->status->value);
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

    // ----------[ Internals ]----------

    /**
     * Saves the task and says that it changed.
     */
    private function saveChange(): void
    {
        $this->save();

        $this->raise(new TaskUpdated($this->id, $this->holder_actor_id, $this->status));
    }

    /**
     * The value the task takes for a given one: a new status when the task can change to it, and an outcome only once the
     * task has ended.
     */
    private function changedValueOf(mixed $value, string $property): mixed
    {
        if ($value instanceof TaskStatus) {
            $this->assertCanChangeTo($value);

            if ($value->is(TaskStatus::Started) && $this->status->isNot(TaskStatus::Started)) {
                $this->started_at = now();
            }

            $this->status = $value;

            if (! $value->isEnded()) {
                $this->outcome->clear();
            }
        }

        if ($this->isOutcomeTooEarly($property)) {
            return $this->outcome;
        }

        return $value;
    }

    /**
     * Whether it is outcome too early.
     */
    private function isOutcomeTooEarly(string $property): bool
    {
        return $property === 'outcome' && ! $this->status->isEnded();
    }

    /**
     * Whether the task has ended and moves to another status than open.
     */
    private function isChangedAfterEnd(TaskStatus $status): bool
    {
        return $this->status->isEnded() && $status->isNot(TaskStatus::Open);
    }

    // ----------[ Scopes ]----------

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
     * Keeps the tasks none of the actors has, also those nobody has.
     *
     * @param  Builder<self>  $query
     * @param  string  ...$actorIds
     */
    #[Scope]
    protected function notHeldBy(Builder $query, string ...$actorIds): void
    {
        $query->where(static fn (Builder $tasks): Builder => $tasks
            ->whereNotIn('holder_actor_id', $actorIds)
            ->orWhereNull('holder_actor_id'));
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
        $query->whereNull('holder_actor_id')->where('needs_holder', false)->where('status', TaskStatus::Open);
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
     * Keeps the tasks being worked on, lowest number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startedLowestNumberFirst(Builder $query): void
    {
        $query->where('status', TaskStatus::Started)->orderBy('number');
    }
}
