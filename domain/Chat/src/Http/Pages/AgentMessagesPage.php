<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\Data\AgentMessagesData;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Requests\ChatAgentMessageShowRequest;
use Domain\Chat\Http\Resolvers\AgentMessagesDataResolver;
use Domain\Core\Agents\Events\AgentDeletionEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the agent of a chat and other agents write to each other, beside the chat, to read along.
 */
#[TypeScript]
#[SharedTab(StartedAgentsCard::class)]
#[PanelComponent('components/panel/AgentMessagesPanel')]
#[ChildAddress('agent-messages/{record}/{at?}', 'chats.agent-messages.show')]
#[PageRequest(ChatAgentMessageShowRequest::class)]
final class AgentMessagesPage extends ChatPanelPageLayout
{
    /**
     * The messages, read again with every new one and when an agent is deleted.
     */
    #[DataResolver(AgentMessagesDataResolver::class, reloadSignals: [
        MessageEvent::class,
        DriverRunShownEvent::class,
        AgentDeletionEvent::class,
    ])]
    public LiveProp|AgentMessagesData $agentMessages;
}
