<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\StartPlan;

use Domain\Plans\PlanCommand;

/**
 * Starts a plan for the actor of this request, a user or an agent alike; starting a started plan changes nothing.
 *
 * @extends PlanCommand<null>
 *
 * @deprecated
 */
final readonly class StartPlanCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
    ) {}
}
