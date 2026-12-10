<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Commands\Unassign;

use App\Deprecated\Assignments\AssignmentCommand;
use App\Deprecated\Assignments\AssignmentGroup;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Support\Assign\AssignmentReference;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Releases one record, or a group whose root is held as the caller saw it, from its holder, in one repeatable-read
 * transaction.
 *
 * @extends AssignmentCommand<AssignmentResult>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class UnassignCommand extends AssignmentCommand
{
    public function __construct(
        public AssignmentReference $expected,
        public RecordIdentity|AssignmentGroup $selection,
    ) {}
}
