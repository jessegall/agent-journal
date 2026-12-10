<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Resources\TaskLogResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of a task's log, numbered within its task.
 *
 * @property string $id
 * @property string $task_id
 * @property string $actor_id
 * @property int $number
 * @property string $text
 * @property bool $is_important
 */
#[Table('task_logs')]
final class TaskLog extends ChildModel
{
    protected function casts(): array
    {
        return ['is_important' => 'boolean'];
    }

    // ----------[ Constructors ]----------

    /**
     * A new log line, numbered one past the task's last, read under the task's lock.
     */
    public static function create(Task $task, Actor $actor, CreateTaskLogData $data): self
    {
        $number = (int) $task->logs()->max('number') + 1;

        $log = new self();
        $log->task_id = $task->id;
        $log->actor_id = $actor->getKey();
        $log->number = $number;
        $log->text = $data->text;
        $log->is_important = $data->isImportant;
        $log->save();
        $log->raise(new TaskLogCreated($task->id, $log->id));

        return $log;
    }

    // ----------[ Answers ]----------

    public function asResource(): TaskLogResource
    {
        return new TaskLogResource(
            $this->id,
            $this->task_id,
            $this->actor_id,
            $this->number,
            $this->text,
            $this->is_important,
        );
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Task, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->orderBy('number');
    }
}
