<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\TellOfAgentWithoutRoom;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notifies the agent above that the provider of an agent has no room, and when the agent is started again.
 *
 * @extends AgentCommand<void>
 */
#[InternalCommand]
final readonly class TellOfAgentWithoutRoomCommand extends AgentCommand
{
    public function __construct(public string $actorId, public string $reason) {}
}
