<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\AutoAssignerDefinition;
use App\Assignments\CandidatesDefinition;

/**
 * A domain that declares auto-assigners for its assignable types and candidate sets to draw records from.
 */
interface AutoAssignmentProvider
{
    /**
     * @return list<AutoAssignerDefinition>
     */
    public function autoAssigners(): array;

    /**
     * @return list<CandidatesDefinition>
     */
    public function assignmentCandidates(): array;
}
