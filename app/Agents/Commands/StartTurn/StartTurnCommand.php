<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartTurn;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The queue worker marks the agent's running session as starting a turn, before its container is made.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class StartTurnCommand extends Command
{
    public function __construct(public string $agentId) {}
}
