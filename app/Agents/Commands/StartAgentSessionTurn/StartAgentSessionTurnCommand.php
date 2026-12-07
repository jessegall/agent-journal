<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgentSessionTurn;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * Starts the turn of one agent session. Only OpenObservedTurn, QueueTurn, StartTurn run it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(StartAgentSessionTurnHandler::class)]
final readonly class StartAgentSessionTurnCommand extends AgentCommand
{
    public function __construct(public string $agentSessionId) {}
}
