<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\ReassignPlanWork;

use App\Assignments\Commands\ReassignGroup\ReassignGroupCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Support\AssignmentResult;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Support\PlanAssignmentGroup;
use Generator;

/**
 * Runs Core's reassigning cascade with the plan's group; a stale expected holder is refused by the writer.
 */
#[Atomic]
final readonly class ReassignPlanWorkHandler extends PlanCommandHandler
{
    public function __construct(
        private PlanAssignmentGroup $groups,
    ) {}

    /**
     * @return Generator<int, ReassignGroupCommand, mixed, AssignmentResult>
     */
    public function handle(ReassignPlanWorkCommand $command): Generator
    {
        $group = $this->groups->for($command->root);

        return yield from Child::result(new ReassignGroupCommand($command->expectedRoot, $command->recipient, $group));
    }
}
