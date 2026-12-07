<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignGroup;

use App\Assignments\AssignmentCommand;
use App\Assignments\AssignmentGroup;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;

/**
 * Gives a group of records to one holder; only the assigning of a plan's work runs it.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
final readonly class AssignGroupCommand extends AssignmentCommand
{
    public function __construct(
        public AssigneeIdentity $recipient,
        public AssignmentGroup $group,
    ) {}
}
