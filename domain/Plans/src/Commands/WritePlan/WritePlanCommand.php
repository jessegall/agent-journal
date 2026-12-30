<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\WritePlan;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Dto\ApprovedAhead;
use Domain\Plans\Dto\PlannedPlan;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\Resources\PlanResource;

/**
 * Writes a plan of an agent with its phases and their tasks at once.
 *
 * @extends PlanCommand<PlanResource>
 */
#[Atomic]
final readonly class WritePlanCommand extends PlanCommand
{
    /**
     * @param  string  $agentActorId
     * @param  PlannedPlan  $plan
     * @param  PlanApproval  $approval
     * @param  Option<ApprovedAhead>  $ahead
     */
    public function __construct(
        public string $agentActorId,
        public PlannedPlan $plan,
        public PlanApproval $approval = PlanApproval::LeftToUser,
        public Option $ahead = new None(),
    ) {}
}
