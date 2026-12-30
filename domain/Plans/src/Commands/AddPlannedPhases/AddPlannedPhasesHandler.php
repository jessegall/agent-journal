<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPlannedPhases;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\AheadPlanSteps;
use Domain\Plans\Support\PlanApprovalSteps;
use Domain\Plans\Support\PlannedWorkWriter;

#[Handles(AddPlannedPhasesCommand::class)]
final readonly class AddPlannedPhasesHandler extends CommandHandler
{
    public function __construct(
        private PlannedWorkWriter $writer,
        private PlanApprovalSteps $steps,
        private AheadPlanSteps $ahead,
    ) {}

    /**
     * Adds the phases; a waiting or approved plan waits for a user again, unless the signed-in one's
     * yes came.
     */
    public function handle(AddPlannedPhasesCommand $command, Plan $plan): Plan
    {
        $kept = $this->ahead->open($command->ahead, $plan);

        $before = $this->steps->reopen($plan);

        $this->writer->addPhases($plan, $command->projectId, $command->phases);

        $this->steps->close($plan, $before, $command->approval);
        $this->ahead->close($kept, $plan, $before);

        return $plan;
    }
}
