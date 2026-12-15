<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The agent activity a chat page starts with: the latest commands of the chat's agent, which the page takes as already
 * seen, so a later broadcast adds only what started after.
 *
 * @implements PageResolver<list<ChatAgentActivityData>>
 */
final readonly class ChatAgentActivityDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private ChatAgentReader $chatAgents,
        private AgentActivityFeed $feed,
    ) {}

    /**
     * @return list<ChatAgentActivityData>
     */
    #[Override]
    public function resolve(): array
    {
        $inbox = $this->request->record();
        $agent = $this->chatAgents->agentOf($inbox);

        return $agent->map(fn (Agent $found): array => $this->feed->recentOf($found->actor_id))->getOrElse([]);
    }
}
