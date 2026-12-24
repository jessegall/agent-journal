<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UpdatePlan;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;

/**
 * Changes a plan's title, brief or status.
 *
 * @extends PlanCommand<PlanResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
final readonly class UpdatePlanCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        public UpdatePlanData $data,
    ) {}
}
