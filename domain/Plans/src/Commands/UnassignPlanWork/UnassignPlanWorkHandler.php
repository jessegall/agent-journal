<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UnassignPlanWork;

use App\Assignments\Commands\Unassign\UnassignCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\AssignmentResult;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Commands\Support\ResolvesAssignmentGroup;
use Generator;

/**
 * Runs Core's releasing cascade with the plan's group; a stale expected holder is refused by the writer.
 *
 * @deprecated
 */
#[Atomic]
final readonly class UnassignPlanWorkHandler extends PlanCommandHandler
{
    use InteractsWithBus;
    use ResolvesAssignmentGroup;

    /**
     * @return Generator<int, UnassignCommand, mixed, AssignmentResult>
     */
    public function handle(UnassignPlanWorkCommand $command): Generator
    {
        $group = $this->assignmentGroupOf($command->root);

        return yield from $this->childResult(new UnassignCommand($command->expectedRoot, $group));
    }
}
