<?php

declare(strict_types=1);

namespace App\Assignments\Commands\UnassignGroup;

use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Support\AssignmentResult;
use Generator;

/**
 * Takes a group held as the caller saw its root held from its holder; only the unassigning of a plan's work runs it.
 */
#[Atomic]
final readonly class UnassignGroupHandler extends AssignmentCommandHandler
{
    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(UnassignGroupCommand $command): Generator
    {
        $this->transaction->assertOpen();
        $this->assertCanUnassign();

        $actor = $command->actor();

        [$group, $finished] = $this->expectedGroup($command->group, $command->expectedRoot);
        $change = $this->groupCleared($group, $finished);
        $fact = self::changeFact($actor, AssignmentReason::Unassigned, $change);

        if ($fact->isDefined()) {
            yield $fact->get()->afterCommit();
        }

        return $change;
    }
}
