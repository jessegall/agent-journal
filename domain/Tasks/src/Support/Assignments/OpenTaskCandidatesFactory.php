<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Assignments;

use App\Actors\ActorReference;
use App\Assignments\CandidatesDescription;
use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\Contracts\AssignmentCandidatesFactory;
use App\Assignments\Enums\CandidatesInputType;
use App\Support\Data\CandidatesReference;
use Domain\Tasks\Exceptions\TaskCandidatesRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * The candidates tasks.open: every open task nobody holds, with no target and no list.
 */
#[Scoped]
final readonly class OpenTaskCandidatesFactory implements AssignmentCandidatesFactory
{
    public const string KEY = 'tasks.open';

    /**
     * @throws TaskCandidatesRefused
     */
    public function open(CandidatesReference $candidates, ActorReference $assignee): AssignmentCandidates
    {
        $this->validate($candidates, $assignee);

        return new OpenTaskCandidates();
    }

    /**
     * @throws TaskCandidatesRefused
     */
    public function validate(CandidatesReference $candidates, ActorReference $assignee): void
    {
        if ($candidates->type !== self::KEY) {
            throw TaskCandidatesRefused::otherCandidates(self::KEY);
        }

        if ($candidates->target !== null) {
            throw TaskCandidatesRefused::targetGiven(self::KEY);
        }

        if ($candidates->recordIds !== []) {
            throw TaskCandidatesRefused::idsGiven(self::KEY);
        }
    }

    public function describe(CandidatesReference $candidates, ActorReference $assignee): CandidatesDescription
    {
        return new CandidatesDescription('Open tasks', 'Every open task nobody holds, oldest first.', CandidatesInputType::None);
    }
}
