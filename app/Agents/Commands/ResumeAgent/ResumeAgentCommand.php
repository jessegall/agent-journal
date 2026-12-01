<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The queue worker starts a new session for an agent that has none running, before its turn: with the driver, account,
 * model and effort its last session ran with.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class ResumeAgentCommand extends Command
{
    public function __construct(public string $agentId) {}
}
