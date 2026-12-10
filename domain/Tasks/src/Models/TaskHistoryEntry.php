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
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Concerns\HasTaskActivity;
use Domain\Tasks\Models\Concerns\TaskSequence;
use Domain\Tasks\Resources\TaskHistoryEntryResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $task_id
 * @property string|null $task_run_id
 * @property int|null $run_number
 * @property string $actor_type
 * @property string $actor_id
 * @property TaskStatus $from_state
 * @property TaskStatus $to_state
 * @property string|null $text
 * @property int $sequence
 * @property CarbonImmutable $created_at
 * @property-read RecordMetadata $record_metadata
 * @property-read Task $task
 * @property-read TaskRun|null $taskRun
 * @property-read TaskTransition $transition
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('task_history')]
final class TaskHistoryEntry extends JournalModel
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
            'from_state' => TaskStatus::class,
            'to_state' => TaskStatus::class,
            'sequence' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Appends the task's change under the id its fact names, after the task's last entry; the caller holds the task's
     * row, so two changes of one task never take the same place.
     */
    public static function create(
        string $id,
        Task $task,
        TaskRun|null $run,
        ActorReference $actor,
        TaskStatus $fromStatus,
        string|null $text = null,
    ): self {
        $entry = new self();
        $entry->setChange($id, $task, $run, $actor, $fromStatus, $text);
        $entry->save();

        return $entry;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskHistoryEntryResource
    {
        return TaskHistoryEntryResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The entry as Tasks' history read gives it, no model leaving the domain.
     *
     * @return Attribute<TaskTransition, never>
     */
    protected function transition(): Attribute
    {
        return Accessor::get(fn () => $this->taskTransition());
    }

    // ----------[ Internals ]----------

    private function taskTransition(): TaskTransition
    {
        return new TaskTransition(
            $this->taskActivity(),
            $this->run_number,
            $this->from_state,
            $this->to_state,
            $this->text,
        );
    }

    private function setChange(
        string $id,
        Task $task,
        TaskRun|null $run,
        ActorReference $actor,
        TaskStatus $fromStatus,
        string|null $text = null,
    ): void {
        $this->task_id = $task->id;
        $this->task_run_id = $run?->id;
        $this->run_number = $run?->run_number;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->from_state = $fromStatus;
        $this->to_state = $task->status;
        $this->text = $text;
        $this->sequence = $task->next_history_sequence;

        $this->id = $id;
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
