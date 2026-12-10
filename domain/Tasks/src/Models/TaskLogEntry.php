<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\TaskLogLine;
use Domain\Tasks\Events\TaskLogged;
use Domain\Tasks\Models\Concerns\HasTaskActivity;
use Domain\Tasks\Models\Concerns\TaskSequence;
use Domain\Tasks\Resources\TaskLogEntryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $task_id
 * @property string $task_run_id
 * @property int $run_number
 * @property string $actor_type
 * @property string $actor_id
 * @property string $text
 * @property int $sequence
 * @property CarbonImmutable $created_at
 * @property-read TaskLogLine $line
 * @property-read RecordMetadata $record_metadata
 * @property-read Task $task
 * @property-read TaskRun $taskRun
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class TaskLogEntry extends JournalModel
{
    use HasTaskActivity;
    use Linkable;
    use OrdersById;
    use TaskSequence;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'run_number' => 'integer',
            'sequence' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Writes the line against the run after the task's last line and tells it; the caller holds the task's row, so
     * two lines of one task never take the same place.
     */
    public static function create(Task $task, TaskRun $run, ActorReference $actor, string $text, int $sequence): self
    {
        $entry = new self();
        $entry->setLog($task, $run, $actor, $text, $sequence);

        $entry->saveAndAssert();
        $entry->raise(new TaskLogged($task->id, $entry->id));

        return $entry;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskLogEntryResource
    {
        return TaskLogEntryResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The line as Tasks' log read gives it, no model leaving the domain.
     *
     * @return Attribute<TaskLogLine, never>
     */
    protected function line(): Attribute
    {
        return Accessor::get(fn () => $this->taskLogLine());
    }

    // ----------[ Internals ]----------

    private function taskLogLine(): TaskLogLine
    {
        return new TaskLogLine(
            $this->taskActivity(),
            $this->run_number,
            $this->text,
        );
    }

    private function setLog(Task $task, TaskRun $run, ActorReference $actor, string $text, int $sequence): void
    {
        $this->task_id = $task->id;
        $this->task_run_id = $run->id;
        $this->run_number = $run->run_number;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->text = $text;
        $this->sequence = $sequence;
    }

    // ----------[ Scopes ]----------

    /**
     * Lines of the tasks the subquery selects, such as the tasks a reader may search.
     *
     * @param  Builder<self>  $query
     * @param  Builder<Task>  $tasks
     */
    #[Scope]
    protected function ofTasksIn(Builder $query, Builder $tasks): void
    {
        $query->whereIn('task_id', $tasks->select('id'));
    }

    /**
     * Lines after one line in the order search walks them: by parent task, then by line id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterSearchKey(Builder $query, string $taskId, string $entryId): void
    {
        $query->where(fn (Builder $later) => $later->laterThanKey($taskId, $entryId));
    }

    /**
     * The entries after that sequence number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function after(Builder $query, int $sequence): void
    {
        $query->where('sequence', '>', $sequence);
    }

    /**
     * The entries in the order of their sequence number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inSequenceOrder(Builder $query): void
    {
        $query->orderBy('sequence');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function laterThanKey(Builder $query, string $taskId, string $entryId): void
    {
        $query->where('task_id', '>', $taskId)
            ->orWhere(fn (Builder $same) => $same->where('task_id', $taskId)->where('id', '>', $entryId));
    }

    /**
     * The task the record belongs to.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * The task run the record belongs to.
     *
     * @return BelongsTo<TaskRun, $this>
     */
    public function taskRun(): BelongsTo
    {
        return $this->belongsTo(TaskRun::class, 'task_run_id');
    }
}
