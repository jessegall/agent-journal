<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignGroup;

use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Support\AssignmentResult;
use Generator;

/**
 * Gives a group's root and its unfinished records to a holder the caller may give them to; only the assigning of a plan's work runs it.
 */
#[Atomic]
final readonly class AssignGroupHandler extends AssignmentCommandHandler
{
    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(AssignGroupCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $actor = $command->actor();

        [$group, $finished] = $this->checkedGroup($command->group);
        $admitted = $this->admittedToFreeRoot($group->root, $command->recipient, $actor);
        $change = $this->groupGiven($group, $finished, $admitted->resolved);
        $fact = self::changeFact($actor, AssignmentReason::Assigned, $change);

        if ($fact->isDefined()) {
            yield $fact->get()->afterCommit();
        }

        return $change->forRequest($admitted->request());
    }
}
