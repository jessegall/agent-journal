<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ChatData extends Data
{
    /**
     * @param  list<AgentOptionData>  $selectedAgents
     * @param  bool  $canCreateChats  Whether the viewer may open a new chat.
     * @param  string|Optional  $addAccountAddress  Where the account wizard opens, given only while no account is signed
     *                                              in: the page then shows No accounts yet in place of the conversation.
     */
    public function __construct(
        #[DataCollectionOf(AgentOptionData::class)]
        public readonly array $selectedAgents,
        #[Ulid]
        public readonly string|Optional $selectedAgentId = new Optional(),
        public readonly ConversationData|Optional $conversation = new Optional(),
        public readonly bool $canCreateChats = false,
        #[Ulid]
        public readonly string|Optional $selectedInboxId = new Optional(),
        public readonly string|Optional $addAccountAddress = new Optional(),
    ) {}
}
