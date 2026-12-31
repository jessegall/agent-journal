<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StopStartedAgents;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Stops the turns of every agent below the one whose turn was stopped, and notes that they stopped with it.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class StopStartedAgentsCommand extends AgentCommand
{
    public function __construct(public string $actorId) {}
}
