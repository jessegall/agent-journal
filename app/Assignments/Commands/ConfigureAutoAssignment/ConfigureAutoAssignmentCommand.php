<?php

declare(strict_types=1);

namespace App\Assignments\Commands\ConfigureAutoAssignment;

use App\Agents\Enums\AccessType;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Support\AutoAssignmentInput;

/**
 * Gives an actor's auto-assignment of one type a new candidates and size, against the revision the caller read.
 *
 * Admission reads holder eligibility and the candidate pool's target before locking the configuration.
 *
 * @extends Command<AutoAssignmentChange>
 */
#[ReadsOneSnapshot]
#[Authorize(AssignmentPolicy::class, AccessType::Create)]
final readonly class ConfigureAutoAssignmentCommand extends Command
{
    public function __construct(
        public AutoAssignmentInput $input,
        public int $expectedRevision,
    ) {}
}
