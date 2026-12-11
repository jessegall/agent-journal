<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PhaseTaskResource;
use Domain\Plans\Resources\PlanResource;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * The reads and writes of the Plans domain.
 */
final readonly class PlansStore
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
        return Plan::query()->withId($id)->firstOrFail();
    }

    /**
     * Every plan, newest number first, for a list page to page.
     *
     * @return ListQuery<Plan>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Plan::query()->newestNumberFirst()->withTaskProgress());
    }

    /**
     * Every plan that holds the task.
     *
     * @return Collection<int, Plan>
     */
    public function plansWithTask(string $taskId): Collection
    {
        return Plan::query()->holdingTask($taskId)->get();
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
            $actor->getKey(),
            $planId,
            $data,
        ));
    }

    /**
     * Deletes the plan.
     */
    public function delete(Actor $actor, string $planId): void
    {
        $this->commands->dispatch(new DeletePlanCommand($actor->getKey(), $planId));
    }

    /**
     * Creates a phase in the plan.
     */
    public function createPhase(Actor $actor, string $planId, CreatePhaseData $data): PhaseResource
    {
        return $this->commands->dispatch(new CreatePhaseCommand(
            $actor->getKey(),
            $planId,
            $data,
        ));
    }

    /**
     * Deletes the phase.
     */
    public function deletePhase(Actor $actor, string $planId, string $phaseId): void
    {
        $this->commands->dispatch(new DeletePhaseCommand($actor->getKey(), $planId, $phaseId));
    }

    /**
     * Adds the task to the phase.
     */
    public function addPhaseTask(Actor $actor, string $planId, string $phaseId, string $taskId): PhaseTaskResource
    {
        return $this->commands->dispatch(new AddPhaseTaskCommand(
            $actor->getKey(),
            $planId,
            $phaseId,
            $taskId,
        ));
    }

    /**
     * Removes the task from the plan.
     */
    public function removeTask(Actor $actor, string $planId, string $taskId): PlanResource
    {
        return $this->commands->dispatch(new RemovePlanTaskCommand(
            $actor->getKey(),
            $planId,
            $taskId,
        ));
    }
}
