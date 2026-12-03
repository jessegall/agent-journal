<?php

declare(strict_types=1);

namespace App\Assignments\Commands\UnassignRecord;

use App\Agents\Enums\AccessType;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Releases one record from the holder the caller saw, in one repeatable-read transaction.
 *
 * The assignable record is read without a lock before the command checks and removes its holding.
 *
 * @extends Command<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(AssignmentPolicy::class, AccessType::Edit)]
final readonly class UnassignRecordCommand extends Command
{
    public function __construct(
        public RecordIdentity $record,
        public AssignmentReference $expected,
    ) {}
}
