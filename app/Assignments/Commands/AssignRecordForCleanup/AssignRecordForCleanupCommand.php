<?php

declare(strict_types=1);

namespace App\Assignments\Commands\AssignRecordForCleanup;

use App\Bus\Attributes\Effect;
use App\Bus\Attributes\Entry;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use App\States\Engine\Enums\CommandEffectType;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * @extends Command<AssignmentResult>
 */
#[RepeatableRead]
#[Entry(CommandEntry::EngineCleanup)]
#[Effect(CommandEffectType::AssignmentChange)]
final readonly class AssignRecordForCleanupCommand extends Command
{
    public const string FILL_SCOPE = 'assignments.fill';

    public function __construct(public RecordIdentity $record, public AssigneeIdentity $recipient) {}
}
