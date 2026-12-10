<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Commands\Assign;

use App\Deprecated\Assignments\AssignmentCommand;
use App\Deprecated\Assignments\AssignmentGroup;
use App\Deprecated\Bus\Attributes\CommandEffectAttribute;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\States\Engine\Enums\CommandEffectType;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;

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
