<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 */
#[Table('tasks')]
final class Task extends RootModel
{
    private const int TITLE_MAX_LENGTH = 200;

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
        $task->number = self::nextNumber();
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

        if (! $data->outcome instanceof Optional && $this->status->isEnded()) {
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
    private function assertMayMoveTo(TaskStatus $status): void
    {
        if ($this->status->isEnded() && $status !== TaskStatus::Open) {
            throw TaskRefused::ended($this->number, $status->value);
        }
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $title): void
    {
        if ($title === '' || mb_strlen($title) > self::TITLE_MAX_LENGTH) {
            throw TaskRefused::invalidTitle($title);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Moves the task to a status; an ended task only reopens, and a task that does not end carries no outcome.
     */
    private function moveTo(TaskStatus $status): void
    {
        $this->assertMayMoveTo($status);
        $this->status = $status;

        if (! $status->isEnded()) {
            $this->outcome = None::create();
        }
    }

    /**
     * The next value of the tasks' own sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('tasks_number_seq') as number");

        return (int) $next->number;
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
     * Keeps the tasks whose title holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('title', '%'.$words.'%');
    }
}
