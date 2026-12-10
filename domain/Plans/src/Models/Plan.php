<?php

declare(strict_types=1);

namespace Domain\Plans\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanCreated;
use Domain\Plans\Events\PlanDeleted;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\Exceptions\PlanRefused;
use Domain\Plans\Resources\PlanResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\Optional;

/**
 * A goal with phases in order, each holding tasks in order: the root of the Plans domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $brief
 * @property PlanStatus $status
 */
#[Table('plans')]
final class Plan extends RootModel
{
    private const int TITLE_MAX_LENGTH = 200;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PlanStatus::Draft->value,
    ];

    protected function casts(): array
    {
        return ['status' => PlanStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new draft plan with the next plan number.
     */
    public static function create(Actor $actor, CreatePlanData $data): self
    {
        $title = trim($data->title);
        self::assertValidTitle($title);

        $plan = new self();
        $plan->actor_id = $actor->getKey();
        $plan->number = self::nextNumber();
        $plan->title = $title;
        $plan->brief = $data->brief;
        $plan->save();
        $plan->raise(new PlanCreated($plan->id, $plan->number));

        return $plan;
    }

    // ----------[ Mutations ]----------

    public function updateWith(UpdatePlanData $data): void
    {
        if (! $data->title instanceof Optional) {
            $this->title = trim($data->title);
            self::assertValidTitle($this->title);
        }

        if (! $data->brief instanceof Optional) {
            $this->brief = $data->brief;
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayMoveTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new PlanUpdated($this->id, $this->status->value));
    }

    /**
     * Removes the plan; its phases and their tasks go with it through their cascading keys.
     */
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new PlanDeleted($this->id, $this->number));

        return $deleted;
    }

    /**
     * Takes a task out of the plan, from whichever phase holds it.
     */
    public function removeTask(string $taskId): void
    {
        $this->assertHolds($taskId);
        $this->phaseTasks()->withTask($taskId)->delete();
        $this->raise(new PlanTaskRemoved($this->id, $taskId));
    }

    // ----------[ Answers ]----------

    public function asResource(): PlanResource
    {
        return new PlanResource($this->id, $this->actor_id, $this->number, $this->title, $this->brief, $this->status);
    }

    public function holds(string $taskId): bool
    {
        return $this->phaseTasks()->withTask($taskId)->exists();
    }

    public function number(): int
    {
        return $this->number;
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<Phase, $this>
     */
    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class);
    }

    /**
     * @return HasMany<PhaseTask, $this>
     */
    public function phaseTasks(): HasMany
    {
        return $this->hasMany(PhaseTask::class);
    }

    // ----------[ Rules ]----------

    private function assertMayMoveTo(PlanStatus $status): void
    {
        if ($this->status->isEnded() && $status !== $this->status) {
            throw PlanRefused::ended($this->number, $status->value);
        }
    }

    private function assertHolds(string $taskId): void
    {
        if (! $this->holds($taskId)) {
            throw PlanRefused::taskNotPlanned($this->number, $taskId);
        }
    }

    /**
     * A plan's or a phase's title holds 1 to 200 characters.
     */
    public static function assertValidTitle(string $title): void
    {
        if ($title === '' || mb_strlen($title) > self::TITLE_MAX_LENGTH) {
            throw PlanRefused::invalidTitle($title);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the plans' own sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('plans_number_seq') as number");

        return (int) $next->number;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingTask(Builder $query, string $taskId): void
    {
        $query->whereHas('phaseTasks', static fn (Builder $places) => $places->where('task_id', $taskId));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('title', '%'.$words.'%');
    }
}
