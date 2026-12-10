<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use App\Support\IdList;
use Carbon\CarbonImmutable;
use Domain\Tasks\Data\TaskGraphEdge;
use Domain\Tasks\Dtos\TaskDependencyLink;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskDependencyChanged;
use Domain\Tasks\Models\Concerns\Api\TaskDependencyRelationApi;
use Domain\Tasks\Resources\TaskDependencyResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $dependent_task_id
 * @property string $prerequisite_task_id
 * @property string $created_by_type
 * @property string $created_by_id
 * @property CarbonImmutable|null $skipped_at
 * @property string|null $skipped_by_type
 * @property string|null $skipped_by_id
 * @property string|null $skip_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Task $dependentTask
 * @property-read Collection<int, TaskDependencyHistory> $history
 * @property-read int|null $history_count
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class TaskDependency extends JournalModel
{
    use Linkable;
    use OrdersById;
    use TaskDependencyRelationApi;

    /**
     * The most tasks a walk up the waits reads before it stops.
     */
    public const int MOST_WALKED = 5000;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skipped_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The dependent now waits on the prerequisite, added by the actor.
     */
    public static function create(Task $dependent, Task $prerequisite, ActorReference $actor): self
    {
        $wait = new self();
        $wait->dependent_task_id = $dependent->id;
        $wait->prerequisite_task_id = $prerequisite->id;
        $wait->created_by_type = $actor->type;
        $wait->created_by_id = $actor->id;

        $wait->saveAndAssert();

        $wait->raise(new TaskDependencyChanged(
            $wait->id,
            $wait->dependent_task_id,
            $wait->prerequisite_task_id,
            TaskDependencyChange::Added,
        ));

        return $wait;
    }

    // ----------[ Mutations ]----------

    /**
     * Skips the wait for the actor with a reason; the dependent no longer waits on it.
     */
    public function skipWait(ActorReference $actor, string $reason): void
    {
        $this->skipped_at = CarbonImmutable::now();
        $this->skipped_by_type = $actor->type;
        $this->skipped_by_id = $actor->id;
        $this->skip_reason = $reason;
        $this->saveAndAssert();

        $this->raise(new TaskDependencyChanged(
            $this->id,
            $this->dependent_task_id,
            $this->prerequisite_task_id,
            TaskDependencyChange::Skipped,
        ));
    }

    /**
     * Removes the wait; its history keeps that it was there.
     */
    public function remove(): void
    {
        $this->delete();

        $this->raise(new TaskDependencyChanged(
            $this->id,
            $this->dependent_task_id,
            $this->prerequisite_task_id,
            TaskDependencyChange::Removed,
        ));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this wait is on one of these tasks.
     *
     * @param  string|list<string>  ...$ids
     */
    public function waitsOnAnyOf(array|string ...$ids): bool
    {
        return IdList::contains($this->prerequisite_task_id, ...$ids);
    }

    public function isSkipped(): bool
    {
        return $this->skipped_at !== null;
    }

    /**
     * The one rule of a wait: met once it is skipped or its prerequisite is finished. Open, started, blocked, cancelled
     * and a prerequisite that is gone (no state) all leave it outstanding.
     */
    public function isSatisfiedBy(TaskStatus|null $prerequisiteState = null): bool
    {
        return $this->isSkipped() || $prerequisiteState === TaskStatus::Finished;
    }

    // ----------[ Getters ]----------

    /**
     * The wait as a link to the task on its other end: that task's number, title and status when it is still there,
     * whether the prerequisite met it, and who skipped it.
     */
    public function linkTo(Task|null $other, string $otherId, Task|null $prerequisite = null): TaskDependencyLink
    {
        $number = $other?->number;
        $title = $other?->title;
        $status = $other?->status;
        $isSatisfied = $this->isSatisfiedBy($prerequisite?->status);
        $skippedBy = $this->skippedBy();

        return new TaskDependencyLink(
            $otherId,
            $number,
            $title,
            $status,
            $isSatisfied,
            $this->skip_reason,
            $this->skipped_at,
            $skippedBy,
        );
    }

    /**
     * The wait as an edge of a task graph, satisfied by the state of its prerequisite among the tasks given by id.
     *
     * @param  array<string, Task>  $tasks
     */
    public function graphEdgeAmong(array $tasks): TaskGraphEdge
    {
        $prerequisite = $tasks[$this->prerequisite_task_id] ?? null;
        $isSatisfied = $this->isSatisfiedBy($prerequisite?->status);

        return new TaskGraphEdge($this->prerequisite_task_id, $this->dependent_task_id, $isSatisfied);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskDependencyResource
    {
        return TaskDependencyResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Task, $this>
     */
    public function dependentTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'dependent_task_id');
    }

    // ----------[ Internals ]----------

    private function skippedBy(): ActorReference|null
    {
        if ($this->hasNoSkipper()) {
            return null;
        }

        return ActorReference::fromStored($this->skipped_by_type, $this->skipped_by_id);
    }

    // ----------[ Scopes ]----------

    /**
     * The waits on the task.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onPrerequisite(Builder $query, string $prerequisiteId): void
    {
        $query->where('prerequisite_task_id', $prerequisiteId);
    }

    /**
     * One row for each task waited on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onePerPrerequisite(Builder $query): void
    {
        $query->groupBy('prerequisite_task_id');
    }

    /**
     * One row for each waiting task.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onePerDependent(Builder $query): void
    {
        $query->groupBy('dependent_task_id');
    }

    /**
     * The waits not skipped whose task waited on is not finished.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unmet(Builder $query): void
    {
        $finished = Task::query()->keys()->finished();

        $query->whereNull('skipped_at')->whereNotIn('prerequisite_task_id', $finished);
    }

    /**
     * The ids of the tasks with a wait not met: not skipped, and its prerequisite gone or not finished, as a subquery
     * a task query narrows by before its count and limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unmetDependentIds(Builder $query): void
    {
        $query->select('dependent_task_id')->unmet();
    }

    /**
     * The changes of the dependency, oldest first.
     *
     * @return HasMany<TaskDependencyHistory, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(TaskDependencyHistory::class, 'task_dependency_id');
    }

    /**
     * @phpstan-assert-if-false !=null $this->skipped_by_type
     * @phpstan-assert-if-false !=null $this->skipped_by_id
     */
    private function hasNoSkipper(): bool
    {
        return $this->skipped_by_type === null || $this->skipped_by_id === null;
    }
}
