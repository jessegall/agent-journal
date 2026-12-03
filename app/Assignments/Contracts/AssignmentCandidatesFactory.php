<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Actors\ActorReference;
use App\Assignments\CandidatesDescription;
use App\Support\Data\CandidatesReference;

/**
 * Checks, describes and opens the candidate sets of one candidates key for the actor who receives their records.
 */
interface AssignmentCandidatesFactory
{
    /**
     * The candidates, ready to hand work to the assignee's members.
     */
    public function open(CandidatesReference $candidates, ActorReference $assignee): AssignmentCandidates;

    /**
     * Fails, with a named exception, when the reference does not fit this candidates or the actor may not draw from it.
     */
    public function validate(CandidatesReference $candidates, ActorReference $assignee): void;

    /**
     * The candidates as the settings page shows it for the assignee.
     */
    public function describe(CandidatesReference $candidates, ActorReference $assignee): CandidatesDescription;
}
