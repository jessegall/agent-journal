<?php

declare(strict_types=1);

namespace App\Assignments\Commands\DisableAutoAssignment;

use App\Agents\Enums\AccessType;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Support\AutoAssignmentKey;

/**
 * Turns an actor's auto-assignment of one type off against the revision the caller read, keeping its candidates and size.
 *
 * The holder's eligibility and the caller's access are read before locking the configuration.
 *
 * @extends Command<AutoAssignmentChange>
 */
#[ReadsOneSnapshot]
#[Authorize(AssignmentPolicy::class, AccessType::Edit)]
final readonly class DisableAutoAssignmentCommand extends Command
{
    public function __construct(
        public AutoAssignmentKey $key,
        public int $expectedRevision,
    ) {}
}
