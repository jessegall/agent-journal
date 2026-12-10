<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Commands\Unassign;

use App\Deprecated\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Deprecated\Assignments\Enums\AssignmentReason;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\Assignments\Commands\Unassign\UnassignCommand;

/**
 * Takes a record, or a group whose root is held as the caller saw it, from its holder; unchanged when nobody holds it.
 *
 * @deprecated
 */
#[Atomic]
final readonly class UnassignHandler extends AssignmentCommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(UnassignCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $change = $this->unassigned($command);
        $fact = $this->changeFact($command->actor(), AssignmentReason::Unassigned, $change);

        if ($fact->isDefined()) {
            yield $this->afterCommit($fact->get());
        }

        return $change;
    }

    /**
     * The change of taking the selection from its holder.
     */
    private function unassigned(UnassignCommand $command): AssignmentResult
    {
        $selection = $command->selection;
        $expected = $command->expected;

        if ($this->isRecordIdentity($selection)) {
            return $this->taken($selection, $expected);
        }

        [$group, $finished] = $this->expectedGroup($selection, $expected);

        return $this->groupCleared($group, $finished);
    }

    /** @phpstan-assert-if-true RecordIdentity $selection */
    private function isRecordIdentity(mixed $selection): bool
    {
        return $selection instanceof RecordIdentity;
    }
}
