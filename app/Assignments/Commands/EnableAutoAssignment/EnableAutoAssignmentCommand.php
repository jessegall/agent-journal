<?php

declare(strict_types=1);

namespace App\Assignments\Commands\EnableAutoAssignment;

use App\Agents\Enums\AccessType;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Support\AutoAssignmentInput;

/**
 * Turns an actor's auto-assignment of one type on with candidates and size, against the revision the caller read.
 *
 * Admission reads holder eligibility and the candidate pool's target before locking the configuration.
 *
 * @extends Command<AutoAssignmentChange>
 */
#[ReadsOneSnapshot]
#[Authorize(AssignmentPolicy::class, AccessType::Edit)]
final readonly class EnableAutoAssignmentCommand extends Command
{
    public function __construct(
        public AutoAssignmentInput $input,
        public int $expectedRevision,
    ) {}
}
