<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeleteAgent;

use App\Agents\AgentCommand;

/**
 * Deletes an agent: it is retired and leaves every list, while its row, sessions and history stay.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class DeleteAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
