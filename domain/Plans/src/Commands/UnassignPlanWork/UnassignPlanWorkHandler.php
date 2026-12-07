<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\UnassignPlanWork;

use App\Assignments\Commands\UnassignGroup\UnassignGroupCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Support\AssignmentResult;
use Domain\Plans\Commands\Support\PlanCommandHandler;
use Domain\Plans\Support\PlanAssignmentGroup;
use Generator;

/**
 * Runs Core's releasing cascade with the plan's group; a stale expected holder is refused by the writer.
 */
#[Atomic]
final readonly class UnassignPlanWorkHandler extends PlanCommandHandler
{
    public function __construct(
        private PlanAssignmentGroup $groups,
    ) {}

    /**
     * @return Generator<int, UnassignGroupCommand, mixed, AssignmentResult>
     */
    public function handle(UnassignPlanWorkCommand $command): Generator
    {
        $group = $this->groups->for($command->root);

        return yield from Child::result(new UnassignGroupCommand($command->expectedRoot, $group));
    }
}
