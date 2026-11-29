<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\CandidatesMembers;

/**
 * The records an auto-assignment draws from, opened by its candidates factory for one pass.
 */
interface AssignmentCandidates
{
    /**
     * The assignees the candidates may hand work to, in the order it tries them.
     */
    public function members(): CandidatesMembers;
}
