<?php

declare(strict_types=1);

namespace App\Assignments\Commands\ReassignRecord;

use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Support\AssignmentResult;
use Generator;

/**
 * Gives a record held as the caller saw it to another holder; unchanged when that holder has it already.
 */
#[Atomic]
final readonly class ReassignRecordHandler extends AssignmentCommandHandler
{
    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(ReassignRecordCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $actor = $command->actor();

        $admitted = $this->admitted($command->record, $command->recipient, $actor);
        $change = $this->replaced($admitted, $command->expected);
        $fact = self::changeFact($actor, AssignmentReason::Reassigned, $change);

        if ($fact->isDefined()) {
            yield $fact->get()->afterCommit();
        }

        return $change->forRequest($admitted->request());
    }
}
