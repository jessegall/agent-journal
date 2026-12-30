<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\HoldPlan;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;

/**
 * Puts an approved or started plan back to wait for a user, as its yes no longer stands.
 *
 * @extends PlanCommand<PlanResource>
 */
#[Atomic]
final readonly class HoldPlanCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
    ) {}
}
