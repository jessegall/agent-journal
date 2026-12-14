<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\UpdateAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(UpdateAgentCommand::class)]
final readonly class UpdateAgentHandler extends CommandHandler
{
    public function __construct(private ActorsApi $actors) {}

    /**
     * Updates the agent with the new values, and gives its actor the name it has now.
     *
     * @param  Agent  $agent
     * @param  UpdateAgentData  $data
     * @return Generator<int, UpdateActorCommand, mixed, Agent>
     */
    public function handle(Agent $agent, UpdateAgentData $data): Generator
    {
        $agent->updateWith($data);

        yield $this->actors->updateActorCommand($agent->actor_id, $agent->actorData());

        return $agent;
    }
}
