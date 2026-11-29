<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Assignments;

use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\CandidatesMembers;

/**
 * The tasks of a started plan, phase by phase and in each phase's order, as read when the candidates was opened.
 */
final readonly class PlanTaskCandidates implements AssignmentCandidates
{
    public function __construct(private CandidatesMembers $members) {}

    public function members(): CandidatesMembers
    {
        return $this->members;
    }
}
