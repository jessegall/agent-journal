<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Assignments;

use App\Assignments\CandidatesMembers;
use App\Assignments\Contracts\AssignmentCandidates;

/**
 * The tasks a reference listed, in its order; a task that ended stays a member, and the assigner skips it.
 */
final readonly class NamedTaskCandidates implements AssignmentCandidates
{
    public function __construct(private CandidatesMembers $members) {}

    public function members(): CandidatesMembers
    {
        return $this->members;
    }
}
