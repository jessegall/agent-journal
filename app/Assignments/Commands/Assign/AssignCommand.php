<?php

declare(strict_types=1);

namespace App\Assignments\Commands\Assign;

use App\Agents\Enums\AccessType;
use App\Assignments\AssignmentCommand;
use App\Assignments\AssignmentGroup;
use App\Assignments\Policies\AssignmentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEffectAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\States\Engine\Enums\CommandEffectType;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Gives one record, or a group's root and its unfinished records, to a holder, in one repeatable-read transaction.
 * Admission reads the assignable record and resolves the destination before the assignment row is locked.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[HandledBy(AssignHandler::class)]
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(AssignmentPolicy::class, AccessType::Create)]
#[CommandEffectAttribute(CommandEffectType::AssignmentChange)]
final readonly class AssignCommand extends AssignmentCommand
{
    public function __construct(
        public AssigneeIdentity $recipient,
        public RecordIdentity|AssignmentGroup $selection,
    ) {}
}
