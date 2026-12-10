<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Commands\Reassign;

use App\Deprecated\Assignments\AssignmentCommand;
use App\Deprecated\Assignments\AssignmentGroup;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\AssignmentReference;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Moves one record, or a group whose root is held as the caller saw it, from that holder to another, in one
 * repeatable-read transaction. Admission resolves the next holder before locking the assignment.
 *
 * @extends AssignmentCommand<AssignmentResult>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class ReassignCommand extends AssignmentCommand
{
    public function __construct(
        public AssignmentReference $expected,
        public AssigneeIdentity $recipient,
        public RecordIdentity|AssignmentGroup $selection,
    ) {}
}
