<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\StartPlan;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Plans\PlanCommand;
use Domain\Plans\Policies\PlanPolicy;

/**
 * Starts a plan for the actor of this request, a user or an agent alike; starting a started plan changes nothing.
 *
 * @extends PlanCommand<null>
 */
#[HandledBy(StartPlanHandler::class)]
#[Authorize(PlanPolicy::class, AccessType::Create)]
final readonly class StartPlanCommand extends PlanCommand
{
    public function __construct(
        public string $planId,
    ) {}
}
