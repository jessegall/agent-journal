<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Chat\Data\StartedAgentStateData;
use Domain\Chat\Entries\StartedAgentStateReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;

/**
 * Reads how the child agents are doing that were started in a chat.
 */
final readonly class ChildStatesReader
{
    /**
     * The most child agents that are read.
     */
    private const int CHILDREN_LIMIT = 40;

    public function __construct(private AgentsApi $agents, private StartedAgentStateReader $states) {}

    /**
     * The states of the child agents of the chat that changed last.
     *
     * @param  string  $inboxId
     * @return list<StartedAgentStateData>
     */
    public function statesIn(string $inboxId): array
    {
        $filters = AgentFilters::startedIn(InboxSubject::of($inboxId))->recentlyChanged();
        $started = $this->agents->findMany($filters->limit(self::CHILDREN_LIMIT));

        return array_values($this->states->statesOf($started->values()));
    }
}
