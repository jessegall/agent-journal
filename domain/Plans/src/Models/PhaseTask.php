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

    // ----------[ Answers ]----------

    public function asResource(): PhaseTaskResource
    {
        return new PhaseTaskResource($this->id, $this->phase_id, $this->task_id, $this->position);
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTask(Builder $query, string $taskId): void
    {
        $query->where('task_id', $taskId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->orderBy('position');
    }
}
