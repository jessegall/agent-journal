<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Domains\ChildModel;
use Domain\Plans\Resources\PhaseTaskResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A task's place in a phase. The task is the Tasks domain's, named here by its id.
 *
 * @property string $id
 * @property string $plan_id
 * @property string $phase_id
 * @property string $task_id
 * @property int $position
 */
#[Table('plan_phase_tasks')]
final class PhaseTask extends ChildModel
{
    // ----------[ Constructors ]----------

    /**
     * Places the task at the position in the phase.
     */
    public static function create(Phase $phase, string $taskId, int $position): self
    {
        $place = new self();
        $place->plan_id = $phase->plan_id;
        $place->phase_id = $phase->id;
        $place->task_id = $taskId;
        $place->position = $position;
        $place->save();

        return $place;
    }

    // ----------[ Getters ]----------

    public function asResource(): PhaseTaskResource
    {
        return PhaseTaskResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the places that hold the task.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTask(Builder $query, string $taskId): void
    {
        $query->where('task_id', $taskId);
    }

    /**
     * Orders the places by position.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->orderBy('position');
    }
}
