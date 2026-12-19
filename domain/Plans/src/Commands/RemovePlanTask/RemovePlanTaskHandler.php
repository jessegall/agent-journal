<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\RemovePlanTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskContract;

#[Handles(RemovePlanTaskCommand::class)]
final readonly class RemovePlanTaskHandler extends CommandHandler
{
    /**
     * Removes the task from the plan.
     */
    public function handle(Plan $plan, TaskContract $task): Plan
    {
        $plan->removeTask($task);

        return $plan;
    }
}
