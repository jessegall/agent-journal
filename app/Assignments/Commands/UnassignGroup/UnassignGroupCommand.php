<?php

declare(strict_types=1);

namespace App\Assignments\Commands\UnassignGroup;

use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentCommand;
use App\Assignments\AssignmentGroup;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;

/**
 * Takes a group of records, held as the caller saw its root held, from its holder; only the unassigning of a plan's work runs it.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[Authorize(AssignmentPolicy::class, AccessType::Delete)]
final readonly class UnassignGroupCommand extends AssignmentCommand
{
    public function __construct(
        public AssignmentReference $expectedRoot,
        public AssignmentGroup $group,
    ) {}
}
