<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\NumberAllocator;
use App\Http\Data\ReaderLineData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Events\TaskLogCreated;
use Domain\Tasks\Resources\TaskLogResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Optional;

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
 * @method static \App\Engine\Domains\ModelQuery<static> inOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('task_logs')]
final class TaskLog extends ChildModel
{
    private const string IMPORTANT_NOTE = 'important';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_important' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new log line, numbered one past the task's last, read under the task's lock.
     */
    public static function create(Task $task, Actor $actor, CreateTaskLogData $data): self
    {
        $log = new self();

        $log->fillFromData($data);

        $log->task_id = $task->id;
        $log->actor_id = $actor->getKey();
        $log->number = NumberAllocator::nextAmong($task->logs());

        $log->save();

        $log->raise(new TaskLogCreated($task->id, $log->id));

        return $log;
    }

    // ----------[ Getters ]----------

    /**
     * The log line as a line of the task's reader, marked when it is important.
     */
    public function toReaderLine(): ReaderLineData
    {
        $note = $this->is_important ? self::IMPORTANT_NOTE : Optional::create();

        return ReaderLineData::from(['text' => $this->text, 'note' => $note]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TaskLogResource
    {
        return TaskLogResource::from($this);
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

    // ----------[ Scopes ]----------

    /**
     * Orders the log lines by number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->orderBy('number');
    }
}
