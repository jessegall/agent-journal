<?php

declare(strict_types=1);

namespace App\Assignments\Commands\DisableAutoAssignment;

use App\Agents\Enums\AccessType;
use App\Assignments\AutoAssignmentChange;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RepeatableRead;
use App\Support\AutoAssignmentKey;
use App\Support\Command;

/**
 * Turns an actor's auto-assignment of one type off against the revision the caller read, keeping its candidates and size.
 *
 * @extends Command<AutoAssignmentChange>
 */
#[RepeatableRead]
#[Authorize(AssignmentPolicy::class, AccessType::Edit)]
final readonly class DisableAutoAssignmentCommand extends Command
{
    public function __construct(
        public AutoAssignmentKey $key,
        public int $expectedRevision,
    ) {}
}
