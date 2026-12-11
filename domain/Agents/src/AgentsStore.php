<?php

declare(strict_types=1);

namespace Domain\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Data\UpdateAgentData;
use Domain\Agents\Models\Agent;
use Domain\Agents\Resources\AgentResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * The reads and writes of the Agents domain.
 */
final readonly class AgentsStore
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
        return Agent::query()->withId($id)->firstOrFail();
    }

    /**
     * Finds the agent of the actor, if there is one.
     *
     * @return Option<Agent>
     */
    public function forActor(Actor $actor): Option
    {
        $agent = Agent::query()->ofActor($actor)->first();

        return Option::fromValue($agent);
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
     * Every agent, newest number first, for a list page to page.
     *
     * @return Builder<Agent>
     */
    public function listQuery(): Builder
    {
        return Agent::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates the agent for an actor.
     */
    public function create(Actor $actor, Actor $participant, CreateAgentData $data): AgentResource
    {
        return $this->commands->dispatch(new CreateAgentCommand(
            $actor->getKey(),
            $participant->getKey(),
            $data,
        ));
    }

    /**
     * Updates the agent.
     */
    public function update(Actor $actor, string $agentId, UpdateAgentData $data): AgentResource
    {
        return $this->commands->dispatch(new UpdateAgentCommand(
            $actor->getKey(),
            $agentId,
            $data,
        ));
    }

    /**
     * Deletes the agent.
     */
    public function delete(Actor $actor, string $agentId): void
    {
        $this->commands->dispatch(new DeleteAgentCommand($actor->getKey(), $agentId));
    }
}
