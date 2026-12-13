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
use Domain\Plans\Models\Concerns\Api\PhaseRelationApi;
use Domain\Plans\Resources\PhaseResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Optional;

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
final class Phase extends ChildModel
{
    use PhaseRelationApi;

    // ----------[ Constructors ]----------

    /**
     * A new phase at the plan's end, placed under the plan's lock.
     */
    public static function create(Plan $plan, CreatePhaseData $data): self
    {
        $position = (int) $plan->phases()->max('position') + 1;

        $phase = new self();

        $phase->fillFromData($data);

        $phase->plan_id = $plan->id;
        $phase->position = $position;

        $phase->save();

        $phase->raise(new PhaseCreated($plan->id, $phase->id));

        return $phase;
    }

    // ----------[ Mutations ]----------

    /**
     * Removes the phase; its tasks leave the plan with it.
     */
    #[Override]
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

        $last = $this->firstPhaseTasksFromLast()->map(static fn (PhaseTask $task): int => $task->position);
        $position = $last->getOrElse(0) + 1;
        $location = $this->createPhaseTask($taskId, $position);

        $this->raise(new PhaseTaskAdded($this->plan_id, $this->id, $taskId));

        return $location;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PhaseResource
    {
        $taskIds = $this->allPhaseTasksInOrder()->pluck('task_id')->values()->all();

        return PhaseResource::from([
            'id' => $this->id,
            'planId' => $this->plan_id,
            'position' => $this->position,
            'title' => $this->title,
            'goal' => $this->goal,
            'taskIds' => $taskIds,
        ]);
    }

    /**
     * The phase's heading in its plan's reader, such as Phase 1 · Build.
     */
    public function heading(): string
    {
        return __('plans.phase.heading', ['position' => $this->position, 'title' => $this->title]);
    }

    /**
     * The phase's goal, then each of its tasks in order with its standing.
     *
     * @return list<ReaderLineData>
     */
    public function readerLines(): array
    {
        $goal = ReaderLineData::from(['text' => $this->goal, 'note' => Optional::create()]);
        $locations = $this->phaseTasks->sortBy('position')->all();
        $tasks = array_map(self::taskLineOf(...), $locations);

        return [
            $goal,
            ...array_values($tasks),
        ];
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

    // ----------[ Internals ]----------

    /**
     * One task of the phase as a line: its number and title, with its standing.
     */
    private static function taskLineOf(PhaseTask $location): ReaderLineData
    {
        $task = $location->task;
        $note = $task->status->label();

        return ReaderLineData::from([
            'text' => __('plans.phase.task_line_of.text', ['number' => $task->number, 'title' => $task->title]),
            'note' => $note,
        ]);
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
