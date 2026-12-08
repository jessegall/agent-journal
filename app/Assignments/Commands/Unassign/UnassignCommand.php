<?php

declare(strict_types=1);

namespace App\Assignments\Commands\Unassign;

use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentCommand;
use App\Assignments\AssignmentGroup;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Releases one record, or a group whose root is held as the caller saw it, from its holder, in one repeatable-read
 * transaction.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(UnassignHandler::class)]
#[Authorize(AssignmentPolicy::class, AccessType::Delete)]
final readonly class UnassignCommand extends AssignmentCommand
{
    public function __construct(
        public AssignmentReference $expected,
        public RecordIdentity|AssignmentGroup $selection,
    ) {}
}
