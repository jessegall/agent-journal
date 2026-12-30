<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\WritePlan;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plans\Commands\ApplyApproval\ApplyApprovalCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\AheadApprovals;
use Domain\Plans\Support\PlanApprovalSteps;
use Domain\Plans\Support\PlannedWorkWriter;

#[Handles(WritePlanCommand::class)]
final readonly class WritePlanHandler extends CommandHandler
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private PlannedWorkWriter $writer,
        private PlanApprovalSteps $steps,
        private AheadApprovals $approvals,
    ) {}

    /**
     * Writes the plan as the agent's, waiting for a user unless a user's yes came with it.
     */
    public function handle(WritePlanCommand $command): Plan
    {
        $planId = $this->current->actingAs($command->agentActorId, fn (): string => $this->write($command));
        $plan = Plan::query()->findOrFail($planId);

        foreach ($command->ahead as $ahead) {
            $this->approvals->claim($ahead, $plan->id, $command->agentActorId);
        }

        $this->steps->close($plan, PlanStatus::AwaitingApproval, $command->approval);

        foreach ($command->ahead as $ahead) {
            $this->commands->dispatch(new ApplyApprovalCommand($plan->id, $ahead->approvalId));
            $plan->refresh();
        }

        return $plan;
    }

    /**
     * @param  WritePlanCommand  $command
     * @return string
     */
    private function write(WritePlanCommand $command): string
    {
        $planned = $command->plan;
        $data = CreatePlanData::new($planned->title, $planned->brief);
        $created = $this->commands->dispatch(new CreatePlanCommand($data));
        $plan = Plan::query()->findOrFail($created->id);

        $this->writer->addPhases($plan, $planned->projectId, $planned->phases);

        return $plan->id;
    }
}
