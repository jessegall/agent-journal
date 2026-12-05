<?php

declare(strict_types=1);

namespace Domain\Tasks\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Enums\TaskWaitChange;
use Domain\Tasks\Events\TaskWaitChanged;
use Domain\Tasks\Resources\TaskWaitResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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
 *
 * @mixin \Eloquent
 */
final class TaskWait extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;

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

        $wait->raise(new TaskWaitChanged(
            $wait->id,
            $wait->dependent_task_id,
            $wait->prerequisite_task_id,
            TaskWaitChange::Added,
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

        $this->raise(new TaskWaitChanged(
            $this->id,
            $this->dependent_task_id,
            $this->prerequisite_task_id,
            TaskWaitChange::Skipped,
        ));
    }

    /**
     * Removes the wait; its history keeps that it was there.
     */
    public function remove(): void
    {
        $this->delete();

        $this->raise(new TaskWaitChanged(
            $this->id,
            $this->dependent_task_id,
            $this->prerequisite_task_id,
            TaskWaitChange::Removed,
        ));
    }

    // ----------[ Predicates ]----------

    public function isSkipped(): bool
    {
        return $this->skipped_at !== null;
    }

    /**
     * The one rule of a wait: met once it is skipped or its prerequisite is finished. Open, started, blocked, cancelled
     * and a prerequisite that is gone (no state) all leave it outstanding.
     */
    public function isSatisfiedBy(TaskStatus|null $prerequisiteState): bool
    {
        return $this->isSkipped() || $prerequisiteState === TaskStatus::Finished;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): TaskWaitResource
    {
        return TaskWaitResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The wait of the dependent on the prerequisite, if there is one.
     */
    public static function findBetween(string $dependentId, string $prerequisiteId): self|null
    {
        return self::query()->ofDependents([$dependentId])->onPrerequisite($prerequisiteId)->first();
    }

    /**
     * The ids of the tasks the given tasks wait on directly, at most limit of them.
     *
     * @param  list<string>  $dependentIds
     * @return list<string>
     */
    public static function resolvePrerequisiteIdsOf(array $dependentIds, int $limit): array
    {
        $ids = self::query()
            ->ofDependents($dependentIds)
            ->onePerPrerequisite()
            ->limit($limit)
            ->pluck('prerequisite_task_id');

        $prerequisiteIds = array_map(strval(...), $ids->all());

        return array_values($prerequisiteIds);
    }

    /**
     * The given tasks that wait on any task.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveDependentIdsAmong(array $ids): array
    {
        $waiting = self::query()
            ->ofDependents($ids)
            ->onePerDependent()
            ->pluck('dependent_task_id');

        $dependentIds = array_map(strval(...), $waiting->all());

        return array_values($dependentIds);
    }

    /**
     * @return Collection<int, self>
     */
    public static function findWaitsOf(string $dependentId, int $limit): Collection
    {
        return self::query()->ofDependents([$dependentId])->oldestFirst()->limit($limit)->get();
    }

    /**
     * @return Collection<int, self>
     */
    public static function findHoldersOf(string $prerequisiteId, int $limit): Collection
    {
        return self::query()->onPrerequisite($prerequisiteId)->oldestFirst()->limit($limit)->get();
    }

    /**
     * The waits among these tasks only: both the task that waits and the task it waits on are among them.
     *
     * @param  list<string>  $ids
     * @return list<self>
     */
    public static function findWithin(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $among = array_flip($ids);

        $waits = self::findWaitsOfTasks($ids);

        $within = array_filter($waits->all(), fn (self $wait) => isset($among[$wait->prerequisite_task_id]));

        return array_values($within);
    }

    /**
     * @param  list<string>  $dependentIds
     * @return Collection<int, self>
     */
    public static function findWaitsOfTasks(array $dependentIds): Collection
    {
        return self::query()->ofDependents($dependentIds)->get();
    }

    // ----------[ Scopes ]----------

    /**
     * The waits of the waiting tasks.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofDependents(Builder $query, array $ids): void
    {
        $query->whereIn('dependent_task_id', $ids);
    }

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
}
