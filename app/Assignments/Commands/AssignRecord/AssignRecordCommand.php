<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignRecord;

use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentCommand;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEffectAttribute;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\States\Engine\Enums\CommandEffectType;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Gives one record to a holder, in one repeatable-read transaction. Admission reads the assignable record and resolves
 * the destination before the assignment row is locked.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(AssignmentPolicy::class, AccessType::Create)]
#[CommandEffectAttribute(CommandEffectType::AssignmentChange)]
final readonly class AssignRecordCommand extends AssignmentCommand
{
    public function __construct(
        public RecordIdentity $record,
        public AssigneeIdentity $recipient,
    ) {}
}
