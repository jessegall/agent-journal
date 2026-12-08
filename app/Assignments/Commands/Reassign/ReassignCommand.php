<?php

declare(strict_types=1);

namespace App\Assignments\Commands\Reassign;

use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentCommand;
use App\Assignments\AssignmentGroup;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Moves one record, or a group whose root is held as the caller saw it, from that holder to another, in one
 * repeatable-read transaction. Admission resolves the next holder before locking the assignment.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(ReassignHandler::class)]
#[Authorize(AssignmentPolicy::class, AccessType::Edit)]
final readonly class ReassignCommand extends AssignmentCommand
{
    public function __construct(
        public AssignmentReference $expected,
        public AssigneeIdentity $recipient,
        public RecordIdentity|AssignmentGroup $selection,
    ) {}
}
