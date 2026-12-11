<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Domains\ChildModel;
use App\Http\Data\ReaderLineData;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Events\PhaseCreated;
use Domain\Plans\Events\PhaseDeleted;
use Domain\Plans\Events\PhaseTaskAdded;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Resources\PhaseResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A step of a plan, holding tasks in order.
 *
 * @property string $id
 * @property string $plan_id
 * @property int $position
 * @property string $title
 * @property string $goal
 */
#[Table('plan_phases')]
final class Phase extends ChildModel
{
    // ----------[ Constructors ]----------

    /**
     * A new phase at the plan's end, placed under the plan's lock.
     */
    public static function create(Plan $plan, CreatePhaseData $data): self
    {
        $title = trim($data->title);
        Plan::assertValidTitle($title);
        $position = (int) $plan->phases()->max('position') + 1;

        $phase = new self();
        $phase->plan_id = $plan->id;
        $phase->position = $position;
        $phase->title = $title;
        $phase->goal = $data->goal;
        $phase->save();
        $phase->raise(new PhaseCreated($plan->id, $phase->id));

        return $phase;
    }

    // ----------[ Mutations ]----------

    /**
     * Removes the phase; its tasks leave the plan with it.
     */
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new PhaseDeleted($this->plan_id, $this->id));

        return $deleted;
    }

    /**
     * Adds a task at the phase's end; a task is in one phase of a plan at most.
     */
    public function addTask(Plan $plan, string $taskId): PhaseTask
    {
        $this->assertNotPlanned($plan, $taskId);
        $position = (int) $this->tasks()->max('position') + 1;
        $place = PhaseTask::create($this, $taskId, $position);
        $this->raise(new PhaseTaskAdded($this->plan_id, $this->id, $taskId));

        return $place;
    }

    // ----------[ Getters ]----------

    public function asResource(): PhaseResource
    {
        $taskIds = array_values($this->tasks()->inOrder()->pluck('task_id')->all());

        return new PhaseResource($this->id, $this->plan_id, $this->position, $this->title, $this->goal, $taskIds);
    }

    /**
     * The phase as a line of its plan's reader: its title, noted with its goal and the ids of its tasks.
     */
    public function toReaderLine(): ReaderLineData
    {
        $taskIds = implode(', ', $this->asResource()->taskIds);

        return new ReaderLineData($this->title, "{$this->goal} Tasks: {$taskIds}");
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /**
     * The phase's task places.
     *
     * @return HasMany<PhaseTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(PhaseTask::class);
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
