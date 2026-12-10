<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\AgentCommand;

/**
 * The restart's turn did not end in time: its run is ended at once.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class KillAgentRunCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $restartId) {}
}
