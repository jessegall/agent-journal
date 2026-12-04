<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;

trait ChatProperties
{
    /**
     * @param  list<AgentOptionData>  $agents
     * @param  list<ChatSummaryData>  $chats
     */
    public function __construct(
        #[DataCollectionOf(AgentOptionData::class)]
        public readonly array $agents,
        #[Ulid]
        public readonly string|Optional $selectedAgentId = new Optional(),
        public readonly ConversationData|Optional $conversation = new Optional(),
        // The chats the viewer is in, for the inbox selector, and whether it may open a new one.
        #[DataCollectionOf(ChatSummaryData::class)]
        public readonly array $chats = [],
        public readonly bool $canCreateChats = false,
        #[Ulid]
        public readonly string|Optional $selectedInboxId = new Optional(),
        // Where the account wizard opens, given only while no account is signed in: the page then shows No accounts
        // yet in place of the conversation.
        public readonly string|Optional $addAccountAddress = new Optional(),
        // Where the chat list's next page starts; none when the agents shown are all there are.
        public readonly AgentPageCursorData|Optional $nextAgents = new Optional(),
    ) {}
}
