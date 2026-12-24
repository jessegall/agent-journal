<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\LinkAgentToRecord;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Records\RecordReference;

/**
 * Links an agent once to a record it read; nothing for an actor that is no agent.
 *
 * @extends Command<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class LinkAgentToRecordCommand extends Command
{
    public function __construct(public string $actorId, public RecordReference $record) {}
}
