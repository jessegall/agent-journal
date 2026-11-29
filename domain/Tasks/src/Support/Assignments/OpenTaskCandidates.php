<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Assignments;

use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\CandidatesMembers;

/**
 * Every task, without listing them: the assigner picks the open ones nobody holds.
 */
final readonly class OpenTaskCandidates implements AssignmentCandidates
{
    public function members(): CandidatesMembers
    {
        return CandidatesMembers::all();
    }
}
