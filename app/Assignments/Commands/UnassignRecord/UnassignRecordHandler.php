<?php

declare(strict_types=1);

namespace App\Assignments\Commands\UnassignRecord;

use App\Assignments\Commands\Support\AssignmentCommandHandler;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Attributes\Atomic;
use App\Bus\Results\AfterCommit;
use App\Support\AssignmentResult;
use Generator;

/**
 * Takes a record from its holder as the caller saw it held; unchanged when nobody holds it.
 */
#[Atomic]
final readonly class UnassignRecordHandler extends AssignmentCommandHandler
{
    /**
     * @return Generator<int, AfterCommit, mixed, AssignmentResult>
     */
    public function handle(UnassignRecordCommand $command): Generator
    {
        $this->transaction->assertOpen();
        $this->assertCanUnassign();

        $actor = $command->actor();

        $change = $this->taken($command->record, $command->expected);
        $fact = self::changeFact($actor, AssignmentReason::Unassigned, $change);

        if ($fact->isDefined()) {
            yield $fact->get()->afterCommit();
        }

        return $change;
    }
}
