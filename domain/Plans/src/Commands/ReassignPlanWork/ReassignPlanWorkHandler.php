<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ReassignPlanWork;

use App\Assignments\Commands\Reassign\ReassignCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\AssignmentResult;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Commands\Support\ResolvesAssignmentGroup;
use Generator;

/**
 * Runs Core's reassigning cascade with the plan's group; a stale expected holder is refused by the writer.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReassignPlanWorkHandler extends PlanCommandHandler
{
    use InteractsWithBus;
    use ResolvesAssignmentGroup;

    /**
     * @return Generator<int, ReassignCommand, mixed, AssignmentResult>
     */
    public function handle(ReassignPlanWorkCommand $command): Generator
    {
        $group = $this->assignmentGroupOf($command->root);

        return yield from $this->childResult(new ReassignCommand($command->expectedRoot, $command->recipient, $group));
    }
}
