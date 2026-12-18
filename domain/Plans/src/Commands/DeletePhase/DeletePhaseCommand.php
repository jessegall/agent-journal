<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\DeletePhase;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;

/**
 * Deletes a phase; its tasks leave the plan.
 *
 * @extends PlanCommand<null>
 */
final readonly class DeletePhaseCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        #[Child(Phase::class)]
        public string $phaseId,
    ) {}
}
