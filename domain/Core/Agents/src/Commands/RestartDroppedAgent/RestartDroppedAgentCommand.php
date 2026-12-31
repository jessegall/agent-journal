<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RestartDroppedAgent;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Makes the try that is due for an agent that dropped out.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class RestartDroppedAgentCommand extends AgentCommand
{
    public function __construct(public string $actorId) {}
}
