<?php

declare(strict_types=1);

namespace App\Agents\Commands\RenameAgent;

use App\Agents\AgentCommand;

/** @extends AgentCommand<null> 
 * @deprecated
 */
final readonly class RenameAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $name) {}
}
