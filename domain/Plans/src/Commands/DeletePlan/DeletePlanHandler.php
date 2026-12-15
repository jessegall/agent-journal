<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePlan;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Jobs\ClosePlanDock;
use Domain\Plans\Models\Plan;
use Generator;

#[Handles(DeletePlanCommand::class)]
final readonly class DeletePlanHandler extends CommandHandler
{
    /**
     * Deletes the plan and takes it out of every dock.
     */
    public function handle(DeletePlanCommand $command, Plan $plan): Generator
    {
        $plan->delete();

        yield new ClosePlanDock($command->planId);
    }
}
