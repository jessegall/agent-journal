<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\Concerns;

use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Models\Agent;

/**
 * Creates a new agent with an actor of its own.
 */
trait CreatesAgents
{
    /**
     * A new agent on the account, on a new actor that carries its name.
     */
    private function createAgentWithActor(ActorsApi $actors, Account $account, CreateAgentData $data): Agent
    {
        $created = $actors->create();
        $participant = $actors->findOrFail($created->id);
        $agent = Agent::create($participant, $account, $data);

        $actors->update($agent->actor_id, $agent->actorData());

        return $agent;
    }
}
