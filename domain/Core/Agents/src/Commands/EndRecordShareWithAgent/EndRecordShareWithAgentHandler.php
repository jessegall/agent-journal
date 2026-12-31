<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\EndRecordShareWithAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(EndRecordShareWithAgentCommand::class)]
final readonly class EndRecordShareWithAgentHandler extends CommandHandler
{
    /**
     * Ends the share; nothing happens to a record that is not shared with the agent.
     */
    public function handle(EndRecordShareWithAgentCommand $command, Actor $actor): void
    {
        Agent::endRecordShareWith($actor, $command->record, $command->agentActorId);
    }
}
