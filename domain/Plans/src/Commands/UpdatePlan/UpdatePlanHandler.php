<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UpdatePlan;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Models\Plan;

#[Handles(UpdatePlanCommand::class)]
final readonly class UpdatePlanHandler extends CommandHandler
{
    /**
     * Updates the plan.
     */
    public function handle(Plan $plan, UpdatePlanData $data): Plan
    {
        $plan->updateWith($data);

        return $plan;
    }
}
