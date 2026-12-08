<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\AssignPlanWork;

use App\Assignments\Commands\Assign\AssignCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\AssignmentResult;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Support\PlanAssignmentGroup;
use Generator;

/**
 * Runs Core's cascade with the plan's group, collected under the plan's structure lock.
 */
#[Atomic]
final readonly class AssignPlanWorkHandler extends PlanCommandHandler
{
    use InteractsWithBus;

    public function __construct(
        private PlanAssignmentGroup $groups,
    ) {}

    /**
     * @return Generator<int, AssignCommand, mixed, AssignmentResult>
     */
    public function handle(AssignPlanWorkCommand $command): Generator
    {
        $group = $this->groups->for($command->root);

        return yield from $this->childResult(new AssignCommand($command->recipient, $group));
    }
}
