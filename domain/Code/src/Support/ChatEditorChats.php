<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatAgents;
use Domain\Code\Contracts\EditorChats;
use Domain\Code\Data\CodeChatData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * The chats of the journal as an editor sends to them.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatEditorChats implements EditorChats
{
    public function __construct(
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private ChatAgents $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatOf(string $inboxId): Option
    {
        $filters = InboxFilters::visibleTo($this->current->actor())->only($inboxId);
        $inbox = Option::fromValue($this->inboxes->findMany($filters)->first());

        return $inbox->map($this->namedChat(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newChatHref(): string
    {
        return route('chats.new');
    }

    /**
     * The chat with the name of its newest agent.
     */
    private function namedChat(InboxContract $inbox): CodeChatData
    {
        $agent = Option::fromValue($this->agents->membersIn($inbox->id)->first());
        $agentName = $agent->map(static fn (AgentContract $member): string => $member->name);

        return new CodeChatData($inbox->id, $inbox->label, $agentName);
    }
}
