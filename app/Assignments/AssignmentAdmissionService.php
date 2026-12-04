<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Access\Contracts\CleanupAdmission;
use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\Contracts\CurrentActor;
use App\Assignments\Commands\AssignRecordForCleanup\AssignRecordForCleanupCommand;
use App\Assignments\Contracts\AssigneeLocks;
use App\Assignments\Contracts\AssignmentDestinationQuery;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Policies\AssignmentRecipientPolicy;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;

/**
 * Admits public assignments in one order: public purpose, the caller's authority over the requested recipient, the
 * recipient's lock, one resolution of the recipient, the final holder's lock, the record and that holder and record
 * are of one project. The caller's own seat never takes part.
 */
final readonly class AssignmentAdmissionService
{
    public function __construct(
        private CurrentActor $actors,
        private CurrentAuthorizer $authorizer,
        private AssignmentProviders $providers,
        private AssigneeLocks $locks,
        private AssignmentDestinationQuery $destinations,
        private CleanupAdmission $cleanup,
        private ProjectJoinValidatorContract $edges,
    ) {}

    public function admitPublic(RecordIdentity $record, AssigneeIdentity $requested): AdmittedAssignment
    {
        $this->providers->assertRegistered($record->type);
        $caller = AssigneeIdentity::of($this->actors->actor());
        $access = AssignmentRecipientPolicy::accessFor($caller, $requested);
        $this->authorizer->authorize(AssignmentRecipientPolicy::class, AssignmentRecipientPolicy::model(), $access);

        return $this->resolve($record, $requested);
    }

    public function admitCleanup(RecordIdentity $record, AssigneeIdentity $requested): AdmittedAssignment
    {
        $this->providers->assertRegistered($record->type);
        $this->cleanup->assertCleanupGranted(AssignRecordForCleanupCommand::FILL_SCOPE);

        return $this->resolve($record, $requested);
    }

    private function resolve(RecordIdentity $record, AssigneeIdentity $requested): AdmittedAssignment
    {
        $this->locks->lockShared([$requested]);
        $holder = $this->destinations->resolve($requested);
        $resolved = $holder->assigneeIdentity();
        $this->locks->lockShared([$resolved]);
        $assignable = $this->providers->recordProvider($record->type)->requireAssignable($record);
        $this->edges->assertJoinable($holder, $assignable);

        return new AdmittedAssignment($record, $requested, $resolved);
    }
}
