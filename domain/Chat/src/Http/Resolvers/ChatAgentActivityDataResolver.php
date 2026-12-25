<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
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

        return $agent
            ->map(static fn (AgentContract $found): DriverRunFilters => DriverRunFilters::byActors($found->actorId))
            ->flatMap(fn (DriverRunFilters $runs): Option => $this->runs->findFirst($runs->forSubjects($subject)))
            ->map(static fn (DriverRunContract $run): RunOrigin => $run->origin())
            ->map($this->feed->recentOf(...))
            ->getOrElse([]);
    }
}
