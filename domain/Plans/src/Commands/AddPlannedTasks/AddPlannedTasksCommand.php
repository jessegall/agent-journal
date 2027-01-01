<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AddPlannedTasks;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Dto\ApprovedAhead;
use Domain\Plans\Dto\PlannedTask;
use Domain\Plans\Enums\PlanApproval;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;

/**
 * Creates tasks at a phase's end.
 *
 * @extends PlanCommand<PlanResource>
 */
#[Atomic]
final readonly class AddPlannedTasksCommand extends PlanCommand
{
    /**
     * @param  string  $planId
     * @param  string  $phaseId
     * @param  string  $projectId
     * @param  list<PlannedTask>  $tasks
     * @param  PlanApproval  $approval
     * @param  Option<ApprovedAhead>  $ahead
     */
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        #[Child(Phase::class)]
        public string $phaseId,
        public string $projectId,
        public array $tasks,
        public PlanApproval $approval = PlanApproval::LeftToUser,
        public Option $ahead = new None(),
    ) {}
}
