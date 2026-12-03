<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Assignments;

use App\Actors\ActorReference;
use App\Assignments\CandidatesDescription;
use App\Assignments\CandidatesMembers;
use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\Contracts\AssignmentCandidatesFactory;
use App\Assignments\Enums\CandidatesInputType;
use App\Support\Data\CandidatesReference;
use Domain\Tasks\Contracts\TaskAssignmentRepository;
use Domain\Tasks\Exceptions\TaskCandidatesRefused;
use Domain\Tasks\Exceptions\TaskMissing;
use Illuminate\Container\Attributes\Scoped;

/**
 * The candidates tasks.named: the 1 to 1,000 tasks a reference lists, in its order. Every listed task must exist and be
 * readable, when the candidates is set up and each time it is opened; one that is not refuses the whole candidates.
 */
#[Scoped]
final readonly class NamedTaskCandidatesFactory implements AssignmentCandidatesFactory
{
    public const string KEY = 'tasks.named';

    public function __construct(private TaskAssignmentRepository $tasks) {}

    /**
     * @throws TaskCandidatesRefused
     * @throws TaskMissing
     */
    public function open(CandidatesReference $candidates, ActorReference $assignee): AssignmentCandidates
    {
        $this->validate($candidates, $assignee);

        return new NamedTaskCandidates(CandidatesMembers::ordered($candidates->recordIds));
    }

    /**
     * @throws TaskCandidatesRefused
     * @throws TaskMissing
     */
    public function validate(CandidatesReference $candidates, ActorReference $assignee): void
    {
        if ($candidates->type !== self::KEY) {
            throw TaskCandidatesRefused::otherCandidates(self::KEY);
        }

        if ($candidates->target !== null) {
            throw TaskCandidatesRefused::targetGiven(self::KEY);
        }

        if ($candidates->recordIds === []) {
            throw TaskCandidatesRefused::noIds(self::KEY);
        }

        $this->tasks->records($candidates->recordIds);
    }

    public function describe(CandidatesReference $candidates, ActorReference $assignee): CandidatesDescription
    {
        return new CandidatesDescription('Named tasks', 'The listed tasks, in the order listed.', CandidatesInputType::RecordIds);
    }
}
