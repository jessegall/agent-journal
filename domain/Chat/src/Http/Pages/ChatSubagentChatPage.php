<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;
use Domain\Chat\Http\Requests\ChatSubagentChatRequest;
use Domain\Chat\Http\Resolvers\ChatSubagentConversationResolver;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The chat tab of a subagent beside its chat.
 */
#[ChildScreen('chat', 'chats.subagents.chat', 'chat.frontend.reader.subagent_reader.chat', Icon::Speech, 20)]
#[PageRequest(ChatSubagentChatRequest::class)]
final class ChatSubagentChatPage extends ChatSubagentTabPageLayout
{
    /**
     * The cards of the messages the agents wrote each other.
     *
     * @var list<ChatEntryData>
     */
    #[DataCollectionOf(ChatEntryData::class)]
    #[DataResolver(ChatSubagentConversationResolver::class, reloadSignals: [AgentEvent::class, MessageEvent::class])]
    public LiveProp|array $subagentMessages;
}
