<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use PhpOption\Option;

/**
 * The reads and writes of the Plans domain.
 */
final readonly class PlansStore implements ResourceStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The plan with the id, or none.
     *
     * @return Option<Plan>
     */
    public function find(string $id): Option
    {
        return Plan::findById($id);
    }

    /**
     * The plan with the id; fails when there is none.
     */
    public function findOrFail(string $id): Plan
    {
        return Plan::query()->findOrFail($id);
    }

    // ----------[ Writes ]----------

    /**
     * Creates a plan.
     */
    public function create(Actor $actor, CreatePlanData $data): PlanResource
    {
        return $this->commands->dispatch(new CreatePlanCommand($actor->getKey(), $data));
    }

    /**
     * Updates the plan.
     */
    public function update(Actor $actor, string $planId, UpdatePlanData $data): PlanResource
    {
        return $this->commands->dispatch(new UpdatePlanCommand(
            $planId,
            $data,
        ));
    }

    /**
     * Deletes the plan.
     */
    public function delete(Actor $actor, string $planId): void
    {
        $this->commands->dispatch(new DeletePlanCommand($planId));
    }

    /**
     * Creates a phase in the plan.
     */
    public function createPhase(Actor $actor, string $planId, CreatePhaseData $data): PhaseResource
    {
        return $this->commands->dispatch(new CreatePhaseCommand(
            $planId,
            $data,
        ));
    }

    /**
     * Removes the task from the plan.
     */
    public function removeTask(Actor $actor, string $planId, string $taskId): PlanResource
    {
        return $this->commands->dispatch(new RemovePlanTaskCommand(
            $planId,
            $taskId,
        ));
    }
}
