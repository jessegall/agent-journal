<?php

declare(strict_types=1);

namespace App\Assignments\Commands\ReassignGroup;

use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Support\AssignmentResult;
use Generator;

/**
 * Gives a group held as the caller saw its root held to another holder; only the reassigning of a plan's work runs it.
 */
#[Atomic]
final readonly class ReassignGroupHandler extends AssignmentCommandHandler
{
    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(ReassignGroupCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $actor = $command->actor();

        [$group, $finished] = $this->expectedGroup($command->group, $command->expectedRoot);
        $admitted = $this->admitted($group->root, $command->recipient, $actor);
        $change = $this->groupGiven($group, $finished, $admitted->resolved);
        $fact = self::changeFact($actor, AssignmentReason::Reassigned, $change);

        if ($fact->isDefined()) {
            yield $fact->get()->afterCommit();
        }

        return $change->forRequest($admitted->request());
    }
}
