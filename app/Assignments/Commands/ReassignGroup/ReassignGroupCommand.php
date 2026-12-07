<?php

declare(strict_types=1);

namespace App\Assignments\Commands\ReassignGroup;

use App\Assignments\AssignmentCommand;
use App\Assignments\AssignmentGroup;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;

/**
 * Gives a group of records, held as the caller saw its root held, to another holder; only the reassigning of a plan's work runs it.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
final readonly class ReassignGroupCommand extends AssignmentCommand
{
    public function __construct(
        public AssignmentReference $expectedRoot,
        public AssigneeIdentity $recipient,
        public AssignmentGroup $group,
    ) {}
}
