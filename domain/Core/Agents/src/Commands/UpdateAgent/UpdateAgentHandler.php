<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\UpdateAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;

#[Handles(UpdateAgentCommand::class)]
final readonly class UpdateAgentHandler extends CommandHandler
{
    public function __construct(private ActorsApi $actors) {}

    /**
     * Updates the agent with the new values, and gives its actor the name it has now.
     */
    public function handle(Agent $agent, UpdateAgentData $data): Agent
    {
        $agent->updateWith($data);

        $this->actors->rename($agent->actor_id, $agent->name);

        return $agent;
    }
}
