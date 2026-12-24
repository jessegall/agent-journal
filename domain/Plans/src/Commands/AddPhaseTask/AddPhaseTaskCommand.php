<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPhaseTask;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseTaskResource;
use Domain\Tasks\Models\Task;

/**
 * Adds a task at a phase's end.
 *
 * @extends PlanCommand<PhaseTaskResource>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone)]
final readonly class AddPhaseTaskCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        #[Child(Phase::class)]
        public string $phaseId,
        #[Target(Task::class)]
        public string $taskId,
    ) {}
}
