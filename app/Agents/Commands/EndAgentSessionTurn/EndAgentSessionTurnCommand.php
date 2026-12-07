<?php

declare(strict_types=1);

namespace App\Agents\Commands\EndAgentSessionTurn;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * Ends the turn of one agent session. Only CloseTerminalTurn, FailTurn, WatchTurn run it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(EndAgentSessionTurnHandler::class)]
final readonly class EndAgentSessionTurnCommand extends AgentCommand
{
    public function __construct(public string $agentSessionId, public bool $isClean) {}
}
