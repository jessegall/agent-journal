<?php

declare(strict_types=1);

namespace App\Agents\Commands\RequestAgentSessionDeparture;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;

/**
 * Requests the departure of one agent session. Only RetireAgent, StopAgent, SwitchAgent, StopRevokedSessions run it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(RequestAgentSessionDepartureHandler::class)]
final readonly class RequestAgentSessionDepartureCommand extends AgentCommand
{
    public function __construct(public string $agentSessionId) {}
}
