<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignRecordForCleanup;

use App\Assignments\AssignmentCommand;
use App\Bus\Attributes\CommandEffectAttribute;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Enums\CommandEntry;
use App\States\Engine\Enums\CommandEffectType;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * The assignable record and the resolved destination are read before locking the assignment.
 *
 * @extends AssignmentCommand<AssignmentResult>
 */
#[ReadsOneSnapshot]
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
#[CommandEffectAttribute(CommandEffectType::AssignmentChange)]
final readonly class AssignRecordForCleanupCommand extends AssignmentCommand
{
    public const string FILL_SCOPE = 'assignments.fill';

    public function __construct(public RecordIdentity $record, public AssigneeIdentity $recipient) {}
}
