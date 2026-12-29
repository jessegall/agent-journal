<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Events\PhaseCreated;
use Domain\Plans\Events\PhaseDeleted;
use Domain\Plans\Events\PhaseTaskAdded;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Models\Concerns\Api\PhaseRelationApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Tasks\Contracts\TaskContract;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A step of a plan, holding tasks in order.
 *
 * @property string $id
 * @property string $plan_id
 * @property int $position
 * @property string $title
 * @property string $goal
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PhaseTask> $phaseTasks
 * @property-read int|null $phase_tasks_count
 * @property-read Collection<int, PhaseTask> $phaseTasksFromLast
 * @property-read int|null $phase_tasks_from_last_count
 * @property-read Collection<int, PhaseTask> $phaseTasksInOrder
 * @property-read int|null $phase_tasks_in_order_count
 * @property-read Plan $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> inOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('plan_phases')]
#[SequenceNumber('position')]
final class Phase extends ChildModel
{
    use PhaseRelationApi;

    // ----------[ Constructors ]----------

    /**
     * A new phase at the plan's end.
     */
    public static function create(Plan $plan, CreatePhaseData $data): self
    {
        $phase = new self();

        $phase->setPlan($plan);
        $phase->fillFromData($data);

        $phase->save();

        $phase->raise(new PhaseCreated($plan->id, $phase->id, $plan->main_actor_id));

        return $phase;
    }

    // ----------[ Mutations ]----------

    /**
     * Removes the phase; its tasks leave the plan with it.
     */
    #[Override]
    public function delete(): bool
    {
        $mainActorId = $this->root->main_actor_id;
        $deleted = (bool) parent::delete();

        $this->raise(new PhaseDeleted($this->plan_id, $this->id, $mainActorId));

        return $deleted;
    }

    /**
     * Adds a task at the phase's end; a task is in one phase of a plan at most.
     */
    public function addTask(Plan $plan, TaskContract $task): PhaseTask
    {
        $this->assertNotPlanned($plan, $task->id);

        $location = $this->createPhaseTask($task);

        $this->raise(new PhaseTaskAdded($this->plan_id, $this->id, $task->id, $plan->main_actor_id));

        return $location;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plan, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /**
     * The phase's task places.
     *
     * @return HasMany<PhaseTask, $this>
     */
    public function phaseTasks(): HasMany
    {
        return $this->hasMany(PhaseTask::class);
    }

    /**
     * The tasks of the phase in their order.
     *
     * @return HasMany<PhaseTask, $this>
     */
    public function phaseTasksInOrder(): HasMany
    {
        return $this->phaseTasks()->inOrder();
    }

    /**
     * The tasks of the phase, the last first.
     *
     * @return HasMany<PhaseTask, $this>
     */
    public function phaseTasksFromLast(): HasMany
    {
        return $this->phaseTasks()->lastFirst();
    }

    // ----------[ Getters ]----------

    /**
     * The ids of the tasks the phase holds.
     *
     * @return list<string>
     */
    public function taskIds(): array
    {
        return $this->phaseTasks->pluck('task_id')->map(strval(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PhaseResource
    {
        return PhaseResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Fails when the plan holds the task already.
     */
    private function assertNotPlanned(Plan $plan, string $taskId): void
    {
        if ($plan->holds($taskId)) {
            throw PlanRefused::taskAlreadyPlanned($plan->number(), $taskId);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the phases by position.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->orderBy('position');
    }
}
