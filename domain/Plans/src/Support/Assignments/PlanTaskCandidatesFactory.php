<?php

declare(strict_types=1);

namespace Domain\Plans\Support\Assignments;

use App\Actors\ActorReference;
use App\Assignments\CandidatesDescription;
use App\Assignments\CandidatesMembers;
use App\Assignments\Contracts\AssignmentCandidates;
use App\Assignments\Contracts\AssignmentCandidatesFactory;
use App\Assignments\Enums\CandidatesInputType;
use App\Assignments\Exceptions\AssignmentCandidatesTooLarge;
use App\Assignments\Exceptions\AssignmentCandidatesUnavailable;
use App\Support\Data\CandidatesReference;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Exceptions\PlanCandidatesRefused;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;

/**
 * The candidates plans.tasks: the tasks of one plan, given out phase by phase while the plan is started.
 */
#[Scoped]
final readonly class PlanTaskCandidatesFactory implements AssignmentCandidatesFactory
{
    public const string KEY = 'plans.tasks';

    /**
     * @throws PlanCandidatesRefused
     * @throws PlanMissing
     * @throws AssignmentCandidatesUnavailable
     * @throws AssignmentCandidatesTooLarge
     */
    public function open(CandidatesReference $candidates, ActorReference $assignee): AssignmentCandidates
    {
        $plan = $this->plan($candidates);
        $members = CandidatesMembers::ordered($plan->candidatesTaskIds());

        return new PlanTaskCandidates($members);
    }

    /**
     * @throws PlanCandidatesRefused
     * @throws PlanMissing
     */
    public function validate(CandidatesReference $candidates, ActorReference $assignee): void
    {
        $this->plan($candidates);
    }

    /**
     * @throws PlanCandidatesRefused
     * @throws PlanMissing
     */
    public function describe(CandidatesReference $candidates, ActorReference $assignee): CandidatesDescription
    {
        $plan = $this->plan($candidates);

        return new CandidatesDescription(
            'Tasks in a started plan',
            "The tasks of plan {$plan->number}, {$plan->title}, phase by phase.",
            CandidatesInputType::Target,
        );
    }

    /**
     * The plan the reference names, once its shape fits this candidates.
     *
     * @throws PlanCandidatesRefused
     * @throws PlanMissing
     */
    private function plan(CandidatesReference $candidates): Plan
    {
        if ($candidates->type !== self::KEY) {
            throw PlanCandidatesRefused::otherCandidates(self::KEY);
        }

        if ($candidates->recordIds !== []) {
            throw PlanCandidatesRefused::idsGiven(self::KEY);
        }

        if (! $candidates->target instanceof RecordIdentity || $candidates->target->type !== Plan::linkType()) {
            throw PlanCandidatesRefused::noPlanTarget(self::KEY);
        }

        return Plan::query()->findOr($candidates->target->id, PlanMissing::throwing()->withId($candidates->target->id));
    }
}
