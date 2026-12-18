<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTask;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseTaskResource;

/**
 * Adds a task at a phase's end.
 *
 * @extends PlanCommand<PhaseTaskResource>
 */
final readonly class AddPhaseTaskCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        #[Child(Phase::class)]
        public string $phaseId,
        public string $taskId,
    ) {}
}
