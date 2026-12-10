<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Resources\TaskDependencyHistoryResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $task_dependency_id
 * @property string $dependent_task_id
 * @property string $prerequisite_task_id
 * @property TaskDependencyChange $change
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $reason
 * @property string|null $batch_id
 * @property CarbonImmutable $created_at
 * @property-read TaskDependency $dependency
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('task_dependency_history')]
final class TaskDependencyHistory extends JournalModel
{
    use Linkable;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'change' => TaskDependencyChange::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the change of the wait, made by the actor, with its reason when it has one.
     */
    public static function create(
        TaskDependency $wait,
        TaskDependencyChange $change,
        ActorReference $actor,
        string|null $reason = null,
        string|null $batchId = null,
    ): self {
        $taskDependencyHistory = new self();
        $taskDependencyHistory->setChange($wait, $change, $actor, $reason, $batchId);
        $taskDependencyHistory->save();

        return $taskDependencyHistory;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskDependencyHistoryResource
    {
        return TaskDependencyHistoryResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setChange(
        TaskDependency $wait,
        TaskDependencyChange $change,
        ActorReference $actor,
        string|null $reason = null,
        string|null $batchId = null,
    ): void {
        $this->task_dependency_id = $wait->id;
        $this->dependent_task_id = $wait->dependent_task_id;
        $this->prerequisite_task_id = $wait->prerequisite_task_id;
        $this->change = $change;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->reason = $reason;
        $this->batch_id = $batchId;
    }

    /**
     * The dependency the change belongs to.
     *
     * @return BelongsTo<TaskDependency, $this>
     */
    public function dependency(): BelongsTo
    {
        return $this->belongsTo(TaskDependency::class, 'task_dependency_id');
    }
}
