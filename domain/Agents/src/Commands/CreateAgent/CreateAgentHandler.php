<?php

declare(strict_types=1);

namespace Domain\Agents\Commands\CreateAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Models\Agent;

#[Handles(CreateAgentCommand::class)]
final readonly class CreateAgentHandler extends CommandHandler
{
    /**
     * Creates the agent for the actor with the next number.
     */
    public function handle(CreateAgentCommand $command, Actor $participant, CreateAgentData $data): Agent
    {
        return Agent::create($participant, $command->accountId, $data, $command->projectId);
    }
}
