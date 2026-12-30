<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPlannedTasks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\AheadPlanSteps;
use Domain\Plans\Support\PlanApprovalSteps;
use Domain\Plans\Support\PlannedWorkWriter;

#[Handles(AddPlannedTasksCommand::class)]
final readonly class AddPlannedTasksHandler extends CommandHandler
{
    public function __construct(
        private PlannedWorkWriter $writer,
        private PlanApprovalSteps $steps,
        private AheadPlanSteps $ahead,
    ) {}

    /**
     * Creates the tasks in the phase; a waiting or approved plan waits for a user again, unless the signed-in one's
     * yes came.
     */
    public function handle(AddPlannedTasksCommand $command, Plan $plan, Phase $phase): Plan
    {
        $kept = $this->ahead->open($command->ahead, $plan);

        $before = $this->steps->reopen($plan);

        $this->writer->addTasks($plan, $phase->id, $command->projectId, $command->tasks);

        $this->steps->close($plan, $before, $command->approval);
        $this->ahead->close($kept, $plan, $before);

        return $plan;
    }
}
