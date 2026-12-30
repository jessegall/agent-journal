<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Plans\Commands\AddPlannedPhases\AddPlannedPhasesCommand;
use Domain\Plans\Commands\AddPlannedTasks\AddPlannedTasksCommand;
use Domain\Plans\Commands\ApproveAhead\ApproveAheadCommand;
use Domain\Plans\Commands\WithdrawApproval\WithdrawApprovalCommand;
use Domain\Plans\Commands\WritePlan\WritePlanCommand;
use Domain\Plans\Contracts\PlanContract;
use Domain\Plans\Dto\ApprovedAhead;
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
        Option $ahead = new None(),
    ): PlanContract {
        $plan = new PlannedPlan($title, $brief, $projectId, $phases);

        return $this->commands->dispatch(new WritePlanCommand($agentActorId, $plan, $approval, $ahead));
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
        Option $ahead = new None(),
    ): PlanContract {
        return $this->commands->dispatch(new AddPlannedPhasesCommand($planId, $projectId, $phases, $approval, $ahead));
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
        Option $ahead = new None(),
    ): PlanContract {
        $command = new AddPlannedTasksCommand($planId, $phaseId, $projectId, $tasks, $approval, $ahead);

        return $this->commands->dispatch($command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function approveAhead(RecordReference $subject): string
    {
        return $this->commands->dispatch(new ApproveAheadCommand($subject))->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdrawApproval(string $approvalId): void
    {
        $this->commands->dispatch(new WithdrawApprovalCommand($approvalId));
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
