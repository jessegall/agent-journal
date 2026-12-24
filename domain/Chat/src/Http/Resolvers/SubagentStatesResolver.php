<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Entries\SubagentStateReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * Reads how the subagents are doing that the agent of the chat started last.
 *
 * @implements PageResolver<list<SubagentStateData>>
 */
final readonly class SubagentStatesResolver implements PageResolver
{
    /**
     * The most subagents that are read.
     */
    private const int SUBAGENTS_LIMIT = 40;

    public function __construct(
        private ConversationChat $chat,
        private AgentsApi $agents,
        private SubagentStateReader $states,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<SubagentStateData>
     */
    #[Override]
    public function resolve(): array
    {
        $filters = AgentFilters::startedIn($this->chat->runSubject())->recentlyChanged();
        $started = $this->agents->findMany($filters->limit(self::SUBAGENTS_LIMIT));

        return array_values($this->states->statesOf($started->values()));
    }
}
