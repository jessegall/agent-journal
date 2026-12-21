<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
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
use Domain\Tasks\Events\TaskEvent;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Concerns\Api\TaskRelationApi;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
 * @property int $number
 * @property string $title
 * @property ClearableOption<string> $brief
 * @property TaskStatus $status
 * @property ClearableOption<string> $outcome
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TaskLog|null $lastLog
 * @property-read Collection<int, TaskLog> $logs
 * @property-read int|null $logs_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChangedFirst(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> lowestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> ownedBy(string $actorId)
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
#[TakesComments(readerNote: 'tasks.comments.read_by', openNote: 'tasks.comments.read_by_none')]
#[Searchable('title', 'brief', 'outcome', 'logs.text')]
#[Mentionable(['task'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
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
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new open task with the next task number.
     */
    public static function create(Actor $actor, CreateTaskData $data): self
    {
        $task = new self();

        $task->setActor($actor);
        $task->fillFromData($data);

        $task->save();

        $task->raise(new TaskCreated($task->id, $task->number));

        return $task;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the task by the given values and raises its update event.
     */
    public function updateWith(UpdateTaskData $data): void
    {
        $this->fillFromData($data, $this->changedValueOf(...));
        $this->save();
        $this->raise(new TaskUpdated($this->id, $this->actor_id, $this->status, $this->hasEnded()));
    }

    /**
     * Removes the task; its log goes with it through its cascading key.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new TaskDeleted($this->id, $this->number));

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
     * The task's owner, then those who wrote in its log.
     *
     * @return list<string>
     */
    #[Override]
    public function workerIds(): array
    {
        $writerIds = $this->logs()->distinct()->pluck('actor_id')->map(strval(...))->all();

        return array_values(array_unique([$this->actor_id, ...$writerIds]));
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
     * Refuses any move except reopening when the task has ended.
     */
    private function assertCanChangeTo(TaskStatus $status): void
    {
        if ($this->isChangedAfterEnd($status)) {
            throw TaskRefused::ended($this->number, $status->value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The value the task takes for a given one: a new status when the task can change to it, and an outcome only once the
     * task has ended.
     */
    private function changedValueOf(mixed $value, string $property): mixed
    {
        if ($value instanceof TaskStatus) {
            $this->assertCanChangeTo($value);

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
     * Keeps the tasks that belong to the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function ownedBy(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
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
