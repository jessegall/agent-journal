<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UpdatePlanTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Data\UpdatePlanTaskData;
use Domain\Plans\Models\Plan;

#[Handles(UpdatePlanTaskCommand::class)]
final readonly class UpdatePlanTaskHandler extends CommandHandler
{
    /**
     * Records in the plan whether the task has ended.
     */
    public function handle(UpdatePlanTaskCommand $command, Plan $plan, UpdatePlanTaskData $data): Plan
    {
        $plan->recordTaskEnd($command->taskId, $data);

        return $plan;
    }
}
