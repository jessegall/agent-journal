<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Commands\Reassign;

use App\Deprecated\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Deprecated\Assignments\Enums\AssignmentReason;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\Assignments\Commands\Reassign\ReassignCommand;

/**
 * Gives a record, or a group whose root is held as the caller saw it, to another holder; unchanged when that holder
 * has it already.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReassignHandler extends AssignmentCommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(ReassignCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $change = $this->reassigned($command);
        $fact = $this->changeFact($command->actor(), AssignmentReason::Reassigned, $change);

        if ($fact->isDefined()) {
            yield $this->afterCommit($fact->get());
        }

        return $change;
    }

    /**
     * The change of moving the selection to the command's holder.
     */
    private function reassigned(ReassignCommand $command): AssignmentResult
    {
        $selection = $command->selection;
        $expected = $command->expected;
        $recipient = $command->recipient;
        $actor = $command->actor();

        if ($this->isRecordIdentity($selection)) {
            $admitted = $this->admitted($selection, $recipient, $actor);

            return $this->replaced($admitted, $expected)->forRequest($admitted->request());
        }

        [$group, $finished] = $this->expectedGroup($selection, $expected);
        $admitted = $this->admitted($group->root, $recipient, $actor);
        $change = $this->groupGiven($group, $finished, $admitted->resolved);

        return $change->forRequest($admitted->request());
    }

    /** @phpstan-assert-if-true RecordIdentity $selection */
    private function isRecordIdentity(mixed $selection): bool
    {
        return $selection instanceof RecordIdentity;
    }
}
