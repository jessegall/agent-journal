<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Support\StartedAgentHistoryReader;
use Override;

/**
 * What this child agent and the agent of the chat wrote each other.
 *
 * @implements PageResolver<list<TalkMessageData>>
 */
final readonly class StartedAgentConversationResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $chat,
        private StartedAgentRequest $child,
        private StartedAgentHistoryReader $work,
    ) {}

    /**
     * The messages in the same order as in the main chat.
     *
     * @return list<TalkMessageData>
     */
    #[Override]
    public function resolve(): array
    {
        $child = $this->child->record();

        return $this->work->talkIn($child, [$this->chat->record()], $this->work->inboxesWithParentOf($child));
    }

    /**
     * The broadcasts after which the cards are read again.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        return $this->work->talkTabEventsOf($this->child->record(), [$this->chat->place()]);
    }
}
