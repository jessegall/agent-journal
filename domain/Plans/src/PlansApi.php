<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Plans domain.
 */
final readonly class PlansApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The plan with the id, or none.
     *
     * @param  string  $id
     * @return Option<PlanResource>
     */
    public function find(string $id): Option
    {
        return Plan::findById($id)->map(static fn (Plan $plan): PlanResource => $plan->asResource());
    }

    /**
     * The plan with the id; fails when there is none.
     */
    public function findOrFail(string $id): PlanResource
    {
        return Plan::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a plan.
     *
     * @param  string  $title
     * @param  Option<string>  $brief
     * @return PlanResource
     */
    public function create(string $title, Option $brief = new None()): PlanResource
    {
        $data = CreatePlanData::from([
            'title' => $title,
            'brief' => $brief,
        ]);

        return $this->commands->dispatch(new CreatePlanCommand($data));
    }

    /**
     * Updates the plan.
     */
    public function update(
        string $planId,
        string|Optional $title = new Optional(),
        string|Optional $brief = new Optional(),
        PlanStatus|Optional $status = new Optional(),
    ): PlanResource {
        $data = UpdatePlanData::from([
            'title' => $title,
            'brief' => $brief,
            'status' => $status,
        ]);

        return $this->commands->dispatch(new UpdatePlanCommand($planId, $data));
    }

    /**
     * Deletes the plan.
     */
    public function delete(string $planId): void
    {
        $this->commands->dispatch(new DeletePlanCommand($planId));
    }

    /**
     * Creates a phase in the plan.
     */
    public function createPhase(string $planId, string $title, string $goal): PhaseResource
    {
        $data = CreatePhaseData::from([
            'title' => $title,
            'goal' => $goal,
        ]);

        return $this->commands->dispatch(new CreatePhaseCommand($planId, $data));
    }

    /**
     * Removes the task from the plan.
     */
    public function removeTask(string $planId, string $taskId): PlanResource
    {
        return $this->commands->dispatch(new RemovePlanTaskCommand($planId, $taskId));
    }
}
