<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignRecord;

use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Support\AssignmentResult;
use Generator;

/**
 * Gives a record to a holder the caller may give it to; unchanged when that holder has it already.
 */
#[Atomic]
final readonly class AssignRecordHandler extends AssignmentCommandHandler
{
    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(AssignRecordCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $actor = $command->actor();

        $admitted = $this->admitted($command->record, $command->recipient, $actor);
        $change = $this->given($admitted);
        $fact = self::changeFact($actor, AssignmentReason::Assigned, $change);

        if ($fact->isDefined()) {
            yield $fact->get()->afterCommit();
        }

        return $change->forRequest($admitted->request());
    }
}
