<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Actors\ActorReference;
use App\Support\Data\RecordIdentity;
use App\Support\OrderedRecordIds;

/**
 * Picks the records of one assignable type an actor may be given next from candidates, and confirms one still qualifies
 * inside the transaction that assigns it. Its domain supplies it.
 */
interface AutoAssigner
{
    /**
     * At most room record ids from the candidates, unheld and still open, in the candidates's order.
     */
    public function pick(
        ActorReference $assignee,
        AssignmentCandidates $candidates,
        int $capacity,
    ): OrderedRecordIds;

    /**
     * Locks the record and fails, with a named exception, when it no longer qualifies to be given out.
     */
    public function requireCandidate(RecordIdentity $record): void;
}
