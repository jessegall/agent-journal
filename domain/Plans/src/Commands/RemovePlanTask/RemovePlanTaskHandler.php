<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RemovePlanTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Plan;

#[Handles(RemovePlanTaskCommand::class)]
final readonly class RemovePlanTaskHandler extends CommandHandler
{
    /**
     * Removes the task from the plan.
     */
    public function handle(RemovePlanTaskCommand $command, Plan $plan): Plan
    {
        $plan->removeTask($command->taskId);

        return $plan;
    }
}
