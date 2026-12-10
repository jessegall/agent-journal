<?php

declare(strict_types=1);

namespace App\Assignments\Commands\Assign;

use App\Assignments\AssignmentCommand;
use App\Assignments\AssignmentGroup;
use App\Bus\Attributes\CommandEffectAttribute;
use App\Bus\Attributes\NeedsOneSnapshot;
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
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
#[CommandEffectAttribute(CommandEffectType::AssignmentChange)]
final readonly class AssignCommand extends AssignmentCommand
{
    public function __construct(
        public AssigneeIdentity $recipient,
        public RecordIdentity|AssignmentGroup $selection,
    ) {}
}
