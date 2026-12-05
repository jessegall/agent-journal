<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Errands;

use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\Contracts\AutoAssigner;
use App\Actors\ActorReference;
use App\Support\OrderedRecordIds;
use App\Support\Data\RecordIdentity;

/**
 * Picks no errand and lets every errand pass as a candidate.
 */
final class ErrandAssigner implements AutoAssigner
{
    public function pick(ActorReference $assignee, AssignmentCandidates $candidates, int $capacity): OrderedRecordIds
    {
        return new OrderedRecordIds([]);
    }

    public function requireCandidate(RecordIdentity $record): void {}
}
