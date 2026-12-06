<?php

declare(strict_types=1);

namespace App\Assignments\Commands\ReassignRecord;

use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentCommand;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Moves one record from the holder the caller saw to another, in one repeatable-read transaction. Admission reads the
 * assignable record and resolves the next holder before locking the assignment.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(AssignmentPolicy::class, AccessType::Edit)]
final readonly class ReassignRecordCommand extends AssignmentCommand
{
    public function __construct(
        public RecordIdentity $record,
        public AssignmentReference $expected,
        public AssigneeIdentity $recipient,
    ) {}
}
