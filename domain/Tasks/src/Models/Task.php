<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Http\TaskStatusAction;
use Domain\Tasks\Models\Concerns\Api\TaskRelationApi;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One unit of work: the root of the Tasks domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $brief
 * @property TaskStatus $status
 * @property Option<string> $outcome
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TaskLog> $logs
 * @property-read int|null $logs_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> ownedBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> startedLowestNumberFirst()
 *
 * @mixin \Eloquent
 */
#[Table('tasks')]
final class Task extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;
    use TaskRelationApi;

    protected const string WORDS_COLUMN = 'title';

    private const int TITLE_MAX_LENGTH = 200;

    private const string READER_RESULT = 'Result';

    private const string READER_CANCEL_REASON = 'Cancelled because';

    private const string READER_LOG = 'Log';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TaskStatus::Open->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'outcome' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new open task with the next task number.
     */
    public static function create(Actor $actor, CreateTaskData $data): self
    {
        $title = trim($data->title);
        self::assertValidTitle($title);

        $task = new self();
        $task->actor_id = $actor->getKey();
        $task->number = NumberAllocator::of(self::class)->next();
        $task->title = $title;
        $task->brief = $data->brief;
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
        if (! $data->title instanceof Optional) {
            $this->title = trim($data->title);
            self::assertValidTitle($this->title);
        }

        if (! $data->brief instanceof Optional) {
            $this->brief = $data->brief;
        }

        if (! $data->status instanceof Optional) {
            $this->moveTo($data->status);
        }

        if ($this->isOutcomeGivenAfterEnd($data)) {
            $this->outcome = new Some($data->outcome);
        }

        $this->save();
        $this->raise(new TaskUpdated($this->id, $this->status->value));
    }

    /**
     * Removes the task; its log goes with it through its cascading key.
     */
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new TaskDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): TaskResource
    {
        return TaskResource::from($this);
    }

    /**
     * The task with its brief, its outcome once it has one, and its log in order.
     */
    public function toRecordReader(): RecordReaderData
    {
        $lines = $this->logs()->inOrder()->get()->map->toReaderLine()->values()->all();

        $reader = RecordReaderData::titled($this->title)
            ->withMeta("Task {$this->number}")
            ->withState($this->status->label(), $this->status->tone())
            ->withFieldWhenSet($this->outcomeLabel(), $this->outcome)
            ->withBody($this->brief)
            ->withSection(self::READER_LOG, $lines);

        $actions = TaskStatusAction::offeredFor($this->status);

        return array_reduce($actions, $this->withAction(...), $reader);
    }

    /**
     * The task as an item of the tasks list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('tasks.show', $this->id);
        $label = "Task {$this->number} · {$this->title}";
        $standing = $this->status->label();

        return ListPageItemData::of($this->id, $label, Icon::Todos, $href)
            ->withLine($standing);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses any move except reopening when the task has ended.
     */
    private function assertMayChangeTo(TaskStatus $status): void
    {
        if ($this->isChangedAfterEnd($status)) {
            throw TaskRefused::ended($this->number, $status->value);
        }
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $title): void
    {
        RequiredText::assertFits($title, self::TITLE_MAX_LENGTH, TaskRefused::invalidTitle(...));
    }

    // ----------[ Internals ]----------

    /**
     * Moves the task to a status; an ended task only reopens, and a task that does not end carries no outcome.
     */
    private function moveTo(TaskStatus $status): void
    {
        $this->assertMayChangeTo($status);
        $this->status = $status;

        if (! $status->isEnded()) {
            $this->outcome = None::create();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the tasks by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Keeps the tasks the actor owns.
     *
     * @param  Builder<self>  $query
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
     * Keeps the tasks being worked on, lowest number first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startedLowestNumberFirst(Builder $query): void
    {
        $query->where('status', TaskStatus::Started)->orderBy('number');
    }

    /**
     * Whether an outcome is given for a task that has ended.
     *
     * @phpstan-assert-if-true string $data->outcome
     *
     * @return bool
     */
    private function isOutcomeGivenAfterEnd(UpdateTaskData $data): bool
    {
        return ! $data->outcome instanceof Optional && $this->status->isEnded();
    }

    /**
     * Whether the task has ended and moves to another status than open.
     */
    private function isChangedAfterEnd(TaskStatus $status): bool
    {
        return $this->status->isEnded() && $status !== TaskStatus::Open;
    }

    /**
     * The reader with one action of the task on it.
     */
    private function withAction(RecordReaderData $reader, TaskStatusAction $action): RecordReaderData
    {
        return $action->addTo($reader, $this->id, $this->number);
    }

    /**
     * What the reader calls the task's outcome: why it was cancelled, or its result.
     */
    private function outcomeLabel(): string
    {
        if ($this->status === TaskStatus::Cancelled) {
            return self::READER_CANCEL_REASON;
        }

        return self::READER_RESULT;
    }
}
