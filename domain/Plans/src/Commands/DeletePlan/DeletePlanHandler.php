<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePlan;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plans\Models\Plan;

#[Handles(DeletePlanCommand::class)]
final readonly class DeletePlanHandler extends CommandHandler
{
    public function handle(Plan $plan): void
    {
        $plan->delete();
    }
}
