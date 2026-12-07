<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignRecordForCleanup;

use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Support\AssignmentResult;
use Generator;

/**
 * Gives a record to a holder for a cleanup the caller was granted, with no policy check of the caller.
 */
#[Atomic]
final readonly class AssignRecordForCleanupHandler extends AssignmentCommandHandler
{
    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(AssignRecordForCleanupCommand $command): Generator
    {
        $this->transaction->assertOpen();

        $actor = $command->actor();

        $admitted = $this->admittedForCleanup($command->record, $command->recipient);
        $change = $this->given($admitted);
        $fact = self::changeFact($actor, AssignmentReason::Assigned, $change);

        if ($fact->isDefined()) {
            yield $fact->get()->afterCommit();
        }

        return $change->forRequest($admitted->request());
    }
}
