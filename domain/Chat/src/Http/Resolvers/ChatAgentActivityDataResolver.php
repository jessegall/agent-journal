<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Listeners\ShowAgentActivity;
use Domain\Core\Agents\AgentsStore;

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
        private AgentsStore $agents,
        private ShowAgentActivity $activities,
    ) {}

    /**
     * @return list<ChatAgentActivityData>
     */
    public function resolve(): array
    {
        $inbox = $this->request->record();
        $agent = $this->agents->forActorIds($inbox->memberActorIds())->first();

        if ($agent === null) {
            return [];
        }

        return $this->activities->recentOf($agent->actor_id);
    }
}
