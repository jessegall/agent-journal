<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\ResourceStore;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The reads and writes of the Agents domain.
 */
final readonly class AgentsStore implements ResourceStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * Finds the agent with the id, if there is one.
     *
     * @return Option<Agent>
     */
    public function find(string $id): Option
    {
        return Agent::findById($id);
    }

    /**
     * Returns the agent with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Agent
    {
        return Agent::query()->findOrFail($id);
    }

    /**
     * Finds the agent of the actor, if there is one.
     *
     * @return Option<Agent>
     */
    public function forActor(Actor $actor): Option
    {
        return Agent::query()->ofActor($actor)->option();
    }

    /**
     * The agents that are the profiles of these actors.
     *
     * @param  list<string>  $actorIds
     * @return Collection<int, Agent>
     */
    public function forActorIds(array $actorIds): Collection
    {
        return Agent::query()->ofActorIds($actorIds)->get();
    }

    /**
     * Whether the actor is an agent.
     */
    public function isAgent(string $actorId): bool
    {
        return Agent::query()->ofActorIds([$actorId])->exists();
    }

    // ----------[ Writes ]----------

    /**
     * Creates the agent for an actor.
     */
    public function create(Actor $actor, Actor $participant, string $accountId, CreateAgentData $data): AgentResource
    {
        return $this->commands->dispatch(new CreateAgentCommand(
            $participant->getKey(),
            $accountId,
            $data,
            None::create(),
        ));
    }

    /**
     * Updates the agent.
     */
    public function update(Actor $actor, string $agentId, UpdateAgentData $data): AgentResource
    {
        return $this->commands->dispatch(new UpdateAgentCommand(
            $agentId,
            $data,
        ));
    }

    /**
     * Deletes the agent.
     */
    public function delete(Actor $actor, string $agentId): void
    {
        $this->commands->dispatch(new DeleteAgentCommand($agentId));
    }
}
