<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPlannedPhases;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Dto\ApprovedAhead;
use Domain\Plans\Dto\PlannedPhase;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;

/**
 * Adds phases with their tasks at a plan's end.
 *
 * @extends PlanCommand<PlanResource>
 */
#[Atomic]
final readonly class AddPlannedPhasesCommand extends PlanCommand
{
    /**
     * @param  string  $planId
     * @param  string  $projectId
     * @param  list<PlannedPhase>  $phases
     * @param  PlanApproval  $approval
     * @param  Option<ApprovedAhead>  $ahead
     */
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        public string $projectId,
        public array $phases,
        public PlanApproval $approval = PlanApproval::LeftToUser,
        public Option $ahead = new None(),
    ) {}
}
