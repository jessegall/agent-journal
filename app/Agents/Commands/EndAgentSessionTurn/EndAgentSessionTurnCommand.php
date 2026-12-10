<?php

declare(strict_types=1);

namespace App\Agents\Commands\EndAgentSessionTurn;

use App\Agents\AgentCommand;

/**
 * Ends the turn of one agent session. Only CloseTerminalTurn, FailTurn, WatchTurn run it.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class EndAgentSessionTurnCommand extends AgentCommand
{
    public function __construct(public string $agentSessionId, public bool $isClean) {}
}
