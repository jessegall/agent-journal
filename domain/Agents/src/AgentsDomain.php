<?php

declare(strict_types=1);

namespace Domain\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Actors\ActorsDomain;
use Domain\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Agents\Commands\CreateAgent\CreateAgentHandler;
use Domain\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Agents\Commands\DeleteAgent\DeleteAgentHandler;
use Domain\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Agents\Commands\UpdateAgent\UpdateAgentHandler;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Data\UpdateAgentData;
use Domain\Agents\Listeners\AnswerNewMessage;
use Domain\Agents\Mcp\Tools\CreateAgentTool;
use Domain\Agents\Mcp\Tools\DeleteAgentTool;
use Domain\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Agents\Models\Agent;
use Domain\Agents\Resources\AgentResource;
use Domain\Inboxes\Events\MessageCreated;
use Domain\Inboxes\InboxesDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * The Agents domain: the named, numbered profiles of actors. The one way in for every other part.
 */
final readonly class AgentsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
            InboxesDomain::class,
        ];
    }

    public function handlers(): array
    {
        return [
            CreateAgentHandler::class,
            UpdateAgentHandler::class,
            DeleteAgentHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateAgentTool::class,
            UpdateAgentTool::class,
            DeleteAgentTool::class,
        ];
    }

    public function listeners(): array
    {
        return [MessageCreated::class => [AnswerNewMessage::class]];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['agent' => Agent::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new AgentSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('agents.index', 'Agents', Icon::Agents),
        );
    }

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
     * Gives the agent with the id, refusing when there is none.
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
        $agent = Agent::query()->withActor($actor)->first();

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
        return Agent::query()->withActorIds($actorIds)->get();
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
        return $this->commands->dispatch(new CreateAgentCommand($actor->getKey(), $participant->getKey(), $data));
    }

    /**
     * Updates the agent.
     */
    public function update(Actor $actor, string $agentId, UpdateAgentData $data): AgentResource
    {
        return $this->commands->dispatch(new UpdateAgentCommand($actor->getKey(), $agentId, $data));
    }

    /**
     * Deletes the agent.
     */
    public function delete(Actor $actor, string $agentId): void
    {
        $this->commands->dispatch(new DeleteAgentCommand($actor->getKey(), $agentId));
    }
}
