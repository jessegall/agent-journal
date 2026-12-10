<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UpdatePlan;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Models\Plan;

/**
 * Changes a plan's title, brief or status.
 */
final readonly class UpdatePlanCommand extends PlanCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Plan::class)]
        public string $planId,
        public UpdatePlanData $data,
    ) {}
}
