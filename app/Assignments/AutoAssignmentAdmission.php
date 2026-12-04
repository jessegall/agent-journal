<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignee;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Contracts\AutoAssignmentAccess;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Assignments\Exceptions\AssignmentRefused;
use App\Assignments\Exceptions\AssignmentTypeUnavailable;
use App\Assignments\Exceptions\AutoAssignmentCandidatesUnknown;
use App\Assignments\Exceptions\AutoAssignmentRefused;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Records\Contracts\RecordRepository;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AutoAssignmentInput;
use App\Support\AutoAssignmentKey;

/**
 * The checks an auto-assignment change passes before anything is written: the acting actor may change the target's
 * auto-assignment, the target may hold records at all, candidates is one its type's domains offer and accepts the
 * reference, and candidates's target record is of the holder's project.
 */
final readonly class AutoAssignmentAdmission
{
    public function __construct(
        private CurrentActor $actors,
        private AutoAssignmentAccess $access,
        private AssignmentProviders $providers,
        private RecordRepository $records,
        private ProjectJoinValidatorContract $edges,
    ) {}

    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     * @throws AssignmentTypeUnavailable
     * @throws AssigneeUnavailable
     */
    public function admitKey(AutoAssignmentKey $key): void
    {
        $this->eligibleHolder($key);
    }

    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     * @throws AssignmentTypeUnavailable
     * @throws AssigneeUnavailable
     * @throws AutoAssignmentCandidatesUnknown
     * @throws CrossProjectEdge
     */
    public function admitInput(AutoAssignmentInput $input): void
    {
        $holder = $this->eligibleHolder($input->key);

        $definitions = $this->providers->candidates($input->key->assignableType);
        $offered = array_map(fn (CandidatesDefinition $candidates) => $candidates->key, $definitions);

        if (! in_array($input->candidates->type, $offered, true)) {
            throw AutoAssignmentCandidatesUnknown::forType($input->key->assignableType);
        }

        $this->providers->candidatesFactory($input->candidates->type)->validate($input->candidates, $input->key->actor);

        if ($input->candidates->target !== null) {
            $this->edges->assertJoinable($holder, $this->records->requireReadable($input->candidates->target));
        }
    }

    /**
     * @throws AutoAssignmentRefused
     * @throws AssignmentRefused
     * @throws AssignmentTypeUnavailable
     * @throws AssigneeUnavailable
     */
    private function eligibleHolder(AutoAssignmentKey $key): Assignee
    {
        $this->providers->assertRegistered($key->assignableType);
        $this->access->assertCanWrite($this->actors->actor(), $key->actor);
        $assignee = AssigneeIdentity::ofActorReference($key->actor);

        return $this->providers->assigneeProvider($assignee->type)->requireEligible($assignee);
    }
}
