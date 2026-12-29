<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Plans\Commands\AddPlannedPhases\AddPlannedPhasesCommand;
use Domain\Plans\Commands\AddPlannedTasks\AddPlannedTasksCommand;
use Domain\Plans\Commands\WritePlan\WritePlanCommand;
use Domain\Plans\Contracts\PlanContract;
use Domain\Plans\Dto\PlannedPlan;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;
use Override;

/**
 * What other domains find of the plans.
 */
final readonly class PlansApi implements Contracts\PlansApi
{
    /**
     * @use AccessesResources<Plan, PlanResource, PlanFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(
        string $agentActorId,
        string $title,
        string $brief,
        string $projectId,
        array $phases,
        PlanApproval $approval = PlanApproval::LeftToUser,
    ): PlanContract {
        $plan = new PlannedPlan($title, $brief, $projectId, $phases);

        return $this->commands->dispatch(new WritePlanCommand($agentActorId, $plan, $approval));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addPhases(
        string $planId,
        string $projectId,
        array $phases,
        PlanApproval $approval = PlanApproval::LeftToUser,
    ): PlanContract {
        return $this->commands->dispatch(new AddPlannedPhasesCommand($planId, $projectId, $phases, $approval));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTasks(
        string $planId,
        string $phaseId,
        string $projectId,
        array $tasks,
        PlanApproval $approval = PlanApproval::LeftToUser,
    ): PlanContract {
        return $this->commands->dispatch(new AddPlannedTasksCommand($planId, $phaseId, $projectId, $tasks, $approval));
    }

    /**
     * Every plan.
     *
     * @return ModelQuery<Plan>
     */
    private function records(): ModelQuery
    {
        return Plan::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): PlanFilters
    {
        return PlanFilters::all();
    }
}
