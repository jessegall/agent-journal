<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Domains\ChildModel;
use Domain\Plans\Resources\PhaseTaskResource;
use Domain\Tasks\Dtos\TaskSummary;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A task's place in a phase. The task is the Tasks domain's, named here by its id.
 *
 * @property string $id
 * @property string $plan_id
 * @property string $phase_id
 * @property string $task_id
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_ended
 * @property-read Plan $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> ended()
 * @method static \App\Engine\Domains\ModelQuery<static> inOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> lastFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofTask(string $taskId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('plan_phase_tasks')]
final class PhaseTask extends ChildModel
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_ended' => false,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_ended' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Places the task at the end of the phase.
     */
    public static function create(Phase $phase, TaskSummary $task): self
    {
        $last = $phase->firstPhaseTasksFromLast()->map(self::positionOf(...));
        $location = new self();

        $location->plan_id = $phase->plan_id;
        $location->phase_id = $phase->id;
        $location->task_id = $task->id;
        $location->is_ended = $task->hasEnded;
        $location->position = $last->getOrElse(0) + 1;

        $location->save();

        return $location;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the task in this place has ended.
     */
    public function hasEndedTask(): bool
    {
        return $this->is_ended;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PhaseTaskResource
    {
        return PhaseTaskResource::from($this);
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

    // ----------[ Internals ]----------

    /**
     * Limits the query to the places whose task has ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->where('is_ended', true);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the places that hold the task.
     *
     * @param  Builder<self>  $query
     * @param  string  $taskId
     */
    #[Scope]
    protected function ofTask(Builder $query, string $taskId): void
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

    /**
     * Orders the tasks from the last of the phase to the first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastFirst(Builder $query): void
    {
        $query->orderByDesc('position');
    }

    /**
     * Where the task stands in its phase.
     */
    private static function positionOf(self $location): int
    {
        return $location->position;
    }
}
