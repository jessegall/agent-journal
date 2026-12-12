<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(CreateAgentCommand::class)]
final readonly class CreateAgentHandler extends CommandHandler
{
    /**
     * Creates the agent for the actor with the next number, and gives the actor its name.
     *
     * @return Generator<int, UpdateActorCommand, mixed, Agent>
     */
    public function handle(CreateAgentCommand $command, Actor $participant, CreateAgentData $data): Generator
    {
        $agent = Agent::create($participant, $command->accountId, $data, $command->projectId);

        yield new UpdateActorCommand($agent->actor_id, $agent->actorData());

        return $agent;
    }
}
