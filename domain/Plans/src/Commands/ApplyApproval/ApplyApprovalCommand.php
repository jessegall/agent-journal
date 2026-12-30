<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ApplyApproval;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;

/**
 * Approves a waiting plan by the yes that was given ahead for it, while that yes stands.
 *
 * @extends PlanCommand<PlanResource>
 */
#[Atomic]
final readonly class ApplyApprovalCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        public string $approvalId,
    ) {}
}
