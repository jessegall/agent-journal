<?php

declare(strict_types=1);

namespace App\Assignments\Commands\Assign;

use App\Actors\ActorReference;
use App\Assignments\AssignmentGroup;
use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Results\AfterCommit;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Generator;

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
