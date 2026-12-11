<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePlan;

use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Plan;

/**
 * Deletes a plan with its phases.
 */
final readonly class DeletePlanCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
    ) {}
}
