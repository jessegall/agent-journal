<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Errands;

use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\Contracts\AssignmentCandidatesFactory;
use App\Assignments\Enums\CandidatesInputType;
use App\Assignments\CandidatesDescription;
use App\Assignments\CandidatesMembers;
use App\Actors\ActorReference;
use App\Support\Data\CandidatesReference;

/**
 * Opens the candidates of every errand.
 */
final class OpenErrandCandidates implements AssignmentCandidatesFactory
{
    public function open(CandidatesReference $candidates, ActorReference $assignee): AssignmentCandidates
    {
        return new class implements AssignmentCandidates
        {
            public function members(): CandidatesMembers
            {
                return CandidatesMembers::all();
            }
        };
    }

    public function validate(CandidatesReference $candidates, ActorReference $assignee): void {}

    public function describe(CandidatesReference $candidates, ActorReference $assignee): CandidatesDescription
    {
        return new CandidatesDescription('Open errands', 'Every errand nobody holds.', CandidatesInputType::None);
    }
}
