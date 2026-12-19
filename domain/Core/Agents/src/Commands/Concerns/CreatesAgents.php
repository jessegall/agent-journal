<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Models\Agent;

/**
 * Creates an agent and gives its actor the agent's name.
 */
trait CreatesAgents
{
    /**
     * A new agent of the actor on the account, whose actor now carries its name.
     */
    private function createNamedAgent(
        ActorsApi $actors,
        Actor $participant,
        Account $account,
        CreateAgentData $data,
    ): Agent {
        $agent = Agent::create($participant, $account, $data);

        $actors->rename($agent->actor_id, $agent->name);

        return $agent;
    }
}
