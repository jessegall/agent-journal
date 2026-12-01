<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The queue worker marks the turn of the agent's running session as failed, when its container could not be started.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class FailTurnCommand extends Command
{
    public function __construct(public string $agentId) {}
}
