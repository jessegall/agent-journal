<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Commands\Assign;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Assignments\AssignmentGroup;
use App\Deprecated\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Deprecated\Assignments\Enums\AssignmentReason;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\Assignments\Commands\Assign\AssignCommand;

/**
 * Gives a record, or a group's root and its unfinished records, to a holder the caller may give it to; unchanged
 * when that holder has it already.
 *
 * @deprecated
 */
#[Atomic]
final readonly class AssignHandler extends AssignmentCommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(AssignCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $actor = $command->actor();

        $change = $this->assigned($command->selection, $command->recipient, $actor);
        $fact = $this->changeFact($actor, AssignmentReason::Assigned, $change);

        if ($fact->isDefined()) {
            yield $this->afterCommit($fact->get());
        }

        return $change;
    }

    /**
     * The change of giving the selection to the holder, refused when a group's root is finished or held by another.
     */
    private function assigned(
        RecordIdentity|AssignmentGroup $selection,
        AssigneeIdentity $recipient,
        ActorReference $actor,
    ): AssignmentResult {
        if ($this->isRecordIdentity($selection)) {
            $admitted = $this->admitted($selection, $recipient, $actor);

            return $this->given($admitted)->forRequest($admitted->request());
        }

        [$group, $finished] = $this->checkedGroup($selection);
        $admitted = $this->admittedToFreeRoot($group->root, $recipient, $actor);
        $change = $this->groupGiven($group, $finished, $admitted->resolved);

        return $change->forRequest($admitted->request());
    }

    /** @phpstan-assert-if-true RecordIdentity $selection */
    private function isRecordIdentity(
        RecordIdentity|AssignmentGroup $selection,
    ): bool {
        return $selection instanceof RecordIdentity;
    }
}
