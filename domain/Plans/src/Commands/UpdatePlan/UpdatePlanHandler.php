<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UpdatePlan;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Jobs\UpdatePlanDock;
use Domain\Plans\Models\Plan;
use Generator;

#[Handles(UpdatePlanCommand::class)]
final readonly class UpdatePlanHandler extends CommandHandler
{
    /**
     * Updates the plan, and docks or closes its card by how its status changed.
     */
    public function handle(UpdatePlanCommand $command, Plan $plan, UpdatePlanData $data): Generator
    {
        $previousStatus = $plan->status;

        $plan->updateWith($data);

        yield new UpdatePlanDock($command->planId, $previousStatus, $plan->status);

        return $plan;
    }
}
