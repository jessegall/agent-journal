<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePlan;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Plan;

/**
 * Deletes a plan with its phases.
 *
 * @extends PlanCommand<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeletePlanCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
    ) {}
}
