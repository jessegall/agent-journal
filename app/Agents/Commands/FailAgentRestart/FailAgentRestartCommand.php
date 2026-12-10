<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\AgentCommand;

/**
 * The restart cannot be applied, for the reason given.
 *
 * @extends AgentCommand<bool>
 *
 * @deprecated
 */
final readonly class FailAgentRestartCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $restartId, public string $reason) {}
}
