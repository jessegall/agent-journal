<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\StartedAgentStateData;
use Domain\Chat\Entries\StartedAgentStateReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * Reads how the child agents are doing that the agent of the chat started last.
 *
 * @implements PageResolver<list<StartedAgentStateData>>
 */
final readonly class StartedAgentStatesResolver implements PageResolver
{
    /**
     * The most child agents that are read.
     */
    private const int CHILDREN_LIMIT = 40;

    public function __construct(
        private ConversationChat $chat,
        private AgentsApi $agents,
        private StartedAgentStateReader $states,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<StartedAgentStateData>
     */
    #[Override]
    public function resolve(): array
    {
        $filters = AgentFilters::startedIn($this->chat->runSubject())->recentlyChanged();
        $started = $this->agents->findMany($filters->limit(self::CHILDREN_LIMIT));

        return array_values($this->states->statesOf($started->values()));
    }
}
