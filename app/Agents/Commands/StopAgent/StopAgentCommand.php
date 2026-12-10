<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentCommand;

/**
 * The owner stops a running agent: its current run stops and its session ends.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class StopAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
