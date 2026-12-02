<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Data\TurnRequest;
use App\Support\Command;

/**
 * The queue worker binds a turn request to the agent's running session, starting a new session like its last one when
 * the one the request named was ended; the answer is the request as it now stands.
 *
 * @extends Command<TurnRequest>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class ResumeAgentCommand extends Command
{
    public function __construct(public TurnRequest $request) {}
}
