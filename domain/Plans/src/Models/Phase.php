<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Assignments\Contracts\Assignable;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Models\Project;
use App\Records\Concerns\HasProjectRecordMetadata;
use App\Records\Contracts\Numbered;
use App\Records\Models\NumberGroup;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Plans\Dtos\PhaseDetail;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Events\PhaseProgressRecorded;
use Domain\Plans\Events\PhaseRevisionAdvanced;
use Domain\Plans\Exceptions\PhaseRevisionChanged;
use Domain\Plans\Models\Concerns\Api\PhaseRelationApi;
use Domain\Plans\Resources\PhaseResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $plan_id
 * @property string $project_id
 * @property string $number_group_id
 * @property int $number
 * @property string $title
 * @property int $revision
 * @property int $total_tasks
 * @property int $finished_tasks
 * @property int $cancelled_tasks
 * @property int $blocked_tasks
 * @property int $started_tasks
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, PhaseCheck> $checks
 * @property-read int|null $checks_count
 * @property-read NumberGroup $numberGroup
 * @property-read Collection<int, PhaseTask> $phaseTasks
 * @property-read int|null $phase_tasks_count
 * @property-read Plan $plan
 * @property-read PlanProgress $progress
 * @property-read Project $project
 * @property-read ProjectRecordMetadata $project_record
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class Phase extends JournalModel implements Assignable, Numbered, ProjectOwned, RootModel
{
    use HasNumber;
    use HasProjectRecordMetadata;
    use Linkable;
    use OrdersById;
    use PhaseRelationApi;
    use ProjectMembership;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'revision' => 1,
        'total_tasks' => 0,
        'finished_tasks' => 0,
        'cancelled_tasks' => 0,
        'blocked_tasks' => 0,
        'started_tasks' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'revision' => 'integer',
            'total_tasks' => 'integer',
            'finished_tasks' => 'integer',
            'cancelled_tasks' => 'integer',
            'blocked_tasks' => 'integer',
            'started_tasks' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The plan's next phase, numbered within it.
     */
    public static function create(Plan $plan, string $title): self
    {
        $phase = new self();
        $phase->title = $title;
        $phase->plan_id = $plan->id;
        $phase->project_id = $plan->project_id;
        $phase->setRelation('plan', $plan);
        $phase->save();

        return $phase;
    }

    // ----------[ Mutations ]----------

    /**
     * The phase took new tasks: it moves to its next revision.
     */
    public function advanceRevision(): void
    {
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new PhaseRevisionAdvanced($this->plan_id, $this->id));
    }

    /**
     * Keeps the tallies of the phase's tasks, changed in the transaction that placed or moved one of them.
     */
    public function recordProgress(PlanProgress $progress): void
    {
        $this->total_tasks = $progress->total;
        $this->finished_tasks = $progress->finished;
        $this->cancelled_tasks = $progress->cancelled;
        $this->blocked_tasks = $progress->blocked;
        $this->started_tasks = $progress->started;
        $this->saveAndAssert();
        $this->raise(new PhaseProgressRecorded($this->plan_id, $this->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PhaseResource
    {
        return PhaseResource::from($this);
    }

    public function assignmentIdentity(): RecordIdentity
    {
        return new RecordIdentity(self::linkType(), $this->id);
    }

    /**
     * A phase is numbered within its plan: plan 12's phase 2.
     */
    public function numberHolder(): Model&LockingModel
    {
        if ($this->relationLoaded('plan')) {
            return $this->plan;
        }

        return $this->plan()->sole();
    }

    /**
     * The phase in a plan read, with the window of its tasks that read shows.
     *
     * @param  list<string>  $ids
     */
    public function withTasks(array $ids): PhaseDetail
    {
        return new PhaseDetail($this->id, $this->plan_id, $this->number, $this->title, $this->revision, $ids);
    }

    /**
     * The phase as a read shows it, with every task in its order.
     *
     * @param  list<string>  $taskIds  the phase's tasks in their order
     */
    public function details(array $taskIds): PhaseDetail
    {
        return new PhaseDetail(
            $this->id,
            $this->plan_id,
            $this->number,
            $this->title,
            $this->revision,
            $taskIds,
        );
    }

    /**
     * @return list<string>
     */
    public function taskIds(): array
    {
        return array_values($this->phaseTasks->map(static fn (PhaseTask $phaseTask) => $phaseTask->task_id)->all());
    }

    /**
     * One page of the phase's tasks after this position: each task id by its position.
     *
     * @return array<int, string>
     */
    public function taskPage(int $afterPosition, int $limit): array
    {
        $page = $this->phaseTasks()->placedAfter($afterPosition)->limit($limit)->pluck('task_id', 'position');

        return $page->map(static fn (mixed $taskId) => (string) $taskId)->all();
    }

    public function nextTaskPosition(): int
    {
        return $this->phaseTasks()->count() + 1;
    }

    /**
     * @return Option<PhaseCheck>
     */
    public function checkFromReceipt(string $receiptId): Option
    {
        return $this->checks()->ofReceipt($receiptId)->option();
    }

    // ----------[ Accessors ]----------

    /**
     * How far the tasks placed in it have got, from the tallies kept on the row; no task is read.
     *
     * @return Attribute<PlanProgress, never>
     */
    protected function progress(): Attribute
    {
        return Accessor::get(fn () => new PlanProgress(
            $this->finished_tasks,
            $this->cancelled_tasks,
            $this->blocked_tasks,
            $this->started_tasks,
            $this->total_tasks,
        ));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<PhaseTask, $this>
     */
    public function phaseTasks(): HasMany
    {
        return $this->hasMany(PhaseTask::class)->inPositionOrder();
    }

    /**
     * @return HasMany<PhaseCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(PhaseCheck::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change made against a revision of the phase that is no longer current.
     *
     * @throws PhaseRevisionChanged
     */
    public function assertAtRevision(int $expectedRevision): void
    {
        if ($this->hasChangedRevision($expectedRevision)) {
            throw PhaseRevisionChanged::for($this->number, $expectedRevision, $this->revision);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * The phase that holds the task, if any.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingTask(Builder $query, string $taskId): void
    {
        $query->whereIn('id', PhaseTask::query()->phaseIds()->ofTask($taskId));
    }

    /**
     * The phases that hold any of the tasks.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function holdingAnyTask(Builder $query, array $ids): void
    {
        $query->whereHas('phaseTasks', static fn (Builder $placed) => $placed->ofTasks($ids));
    }

    /**
     * The plan's phases.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofPlan(Builder $query, string $planId): void
    {
        $query->where('plan_id', $planId);
    }

    /**
     * The phases of the plans.
     *
     * @param  Builder<self>  $query
     * @param  array<int, int|string>  $ids
     */
    #[Scope]
    protected function ofPlans(Builder $query, array $ids): void
    {
        $query->whereIn('plan_id', $ids);
    }

    /**
     * The phase of that number within its plan.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function numbered(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * The phases numbered after that number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function numberedAfter(Builder $query, int $number): void
    {
        $query->where('number', '>', $number);
    }

    /**
     * The phases in the order of their number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inNumberOrder(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * One group of rows for each plan.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function perPlan(Builder $query): void
    {
        $query->groupBy('plan_id');
    }

    /**
     * The rows with their plan loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPlan(Builder $query): void
    {
        $query->with('plan');
    }

    /**
     * The phases numbered after the given number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterNumber(Builder $query, int $number): void
    {
        $query->where('number', '>', $number);
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    private function hasChangedRevision(int $expectedRevision): bool
    {
        return $this->revision !== $expectedRevision;
    }
}
