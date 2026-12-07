<?php

declare(strict_types=1);

namespace App\Agents\Commands\ResumeAgent;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sessions\Data\TurnRequest;

/**
 * The queue worker binds a turn request to the agent's running session, starting a new session like its last one when
 * the one the request named was ended; the answer is the request as it now stands.
 *
 * @extends AgentCommand<TurnRequest>
 */
#[HandledBy(ResumeAgentHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class ResumeAgentCommand extends AgentCommand
{
    public function __construct(public TurnRequest $request) {}
}
