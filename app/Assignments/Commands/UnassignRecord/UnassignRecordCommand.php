<?php

declare(strict_types=1);

namespace App\Assignments\Commands\UnassignRecord;

use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentCommand;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Releases one record from the holder the caller saw, in one repeatable-read transaction. The assignable record is read
 * without a lock before the command checks and removes its holding.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(AssignmentPolicy::class, AccessType::Delete)]
final readonly class UnassignRecordCommand extends AssignmentCommand
{
    public function __construct(
        public RecordIdentity $record,
        public AssignmentReference $expected,
    ) {}
}
