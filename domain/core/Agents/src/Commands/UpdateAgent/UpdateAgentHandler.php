<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\UpdateAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;

#[Handles(UpdateAgentCommand::class)]
final readonly class UpdateAgentHandler extends CommandHandler
{
    /**
     * Updates the agent with the new values.
     */
    public function handle(Agent $agent, UpdateAgentData $data): Agent
    {
        $agent->updateWith($data);

        return $agent;
    }
}
