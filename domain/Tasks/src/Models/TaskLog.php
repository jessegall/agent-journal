<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Search\Attributes\WrittenBy;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Dto\TaskLogView;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Models\Concerns\Api\TaskLogRelationApi;
use Domain\Tasks\Resources\TaskLogResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A line of a task's log, numbered within its task.
 *
 * @property string $id
 * @property string $task_id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property bool $is_important
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Task $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> important()
 * @method static \App\Engine\Domains\ModelQuery<static> inOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> shownIn(\Domain\Tasks\Dto\TaskLogView $view)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenBy(string $actorId)
 *
 * @mixin \Eloquent
 */
#[Table('task_logs')]
#[SequenceNumber('number')]
#[WrittenBy]
final class TaskLog extends ChildModel
{
    use BelongsToOneActor;
    use TaskLogRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['is_important' => 'boolean'];
    }

    // ----------[ Constructors ]----------

    /**
     * A new log line, numbered one past the task's last.
     */
    public static function create(Task $task, Actor $actor, CreateTaskLogData $data): self
    {
        $log = new self();

        $log->setActor($actor);

        $log->setTask($task);

        $log->fillFromData($data);

        $log->save();

        $log->raise(new TaskLogCreated($task->id, $log->id, $actor->actorId(), $task->holder_actor_id));

        return $log;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Task, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TaskLogResource
    {
        return TaskLogResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the log lines by number, the oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * Keeps the lines that are important.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function important(Builder $query): void
    {
        $query->where('is_important', true);
    }

    /**
     * The log lines, the newest first, and only the important ones when the view shows those.
     *
     * @param  Builder<self>  $query
     * @param  TaskLogView  $view
     */
    #[Scope]
    protected function shownIn(Builder $query, TaskLogView $view): void
    {
        if ($view->isImportantOnly) {
            $query->important();
        }

        $query->orderByDesc('number')->limit($view->lineCount);
    }

    /**
     * Keeps the lines the actor wrote.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function writtenBy(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }
}
