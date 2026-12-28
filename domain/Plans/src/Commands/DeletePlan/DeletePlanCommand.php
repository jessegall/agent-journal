<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePlan;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Plan;

/**
 * Deletes a plan with its phases.
 *
 * @extends PlanCommand<null>
 */
#[Atomic]
#[DeletesWork(Plan::class)]
#[Policy(Plan::class, Authorize::Delete)]
#[PageCommand(outcome: PageOutcome::List)]
final readonly class DeletePlanCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
    ) {}
}
