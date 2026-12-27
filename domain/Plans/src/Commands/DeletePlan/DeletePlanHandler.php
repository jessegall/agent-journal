<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePlan;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanTaskStartChooser;

#[Handles(DeletePlanCommand::class)]
final readonly class DeletePlanHandler extends CommandHandler
{
    public function __construct(private PlanTaskStartChooser $starter) {}

    /**
     * Deletes the plan; its tasks wait when nobody approved it.
     */
    public function handle(DeletePlanCommand $command, Plan $plan): void
    {
        $taskIds = $plan->taskIds();

        $plan->delete();

        $this->starter->leaveToChoice($plan->status, $taskIds);
    }
}
