<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\InboxSubject;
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
        private ConversationChat $chat,
        private ChatAgentReader $chatAgents,
        private AgentActivityFeed $feed,
        private DriverRunStore $runs,
    ) {}

    /**
     * @return list<ChatAgentActivityData>
     */
    #[Override]
    public function resolve(): array
    {
        $inbox = $this->chat->record();
        $subject = InboxSubject::of($inbox->id);
        $agent = $this->chatAgents->agentOf($inbox);

        $origin = $agent->flatMap(
            fn (AgentContract $found): Option => $this->runs->newestOriginOf($found->actorId, $subject),
        );

        return $origin->map($this->feed->recentOf(...))->getOrElse([]);
    }
}
