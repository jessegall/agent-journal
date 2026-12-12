<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Shell\Events\ProcessEvent;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatFileEditData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Resolvers\ChatActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentBarDataResolver;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\ChatFileEditsDataResolver;
use Domain\Chat\Http\Resolvers\ChatSubagentsDataResolver;
use Domain\Chat\Http\Resolvers\ChatTerminalDataResolver;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat: its messages and marks in the order they happened, with the tools and subagents its agent used beside it.
 * Opening it changes nothing.
 */
#[TypeScript]
final class ChatShowPage extends ChatPageLayout
{
    /**
     * @var list<ChatEntryData>
     */
    #[DataCollectionOf(ChatEntryData::class)]
    #[DataResolver(ChatEntriesDataResolver::class, invalidatedBy: [
        InboxEvent::class,
        MessageEvent::class,
        ChatEvent::class,
        ProcessEvent::class,
    ])]
    public LiveProp|array $entries;

    #[DataResolver(ChatAgentBarDataResolver::class, invalidatedBy: [ChatEvent::class, DriverRunEvent::class, AgentWaitEvent::class, PresenceEvent::class])]
    public LiveProp|ChatAgentBarData $agentBar;

    /**
     * The agent's latest commands, each broadcast delivering them without a reload, unthrottled.
     *
     * @var list<ChatAgentActivityData>
     */
    #[DataCollectionOf(ChatAgentActivityData::class)]
    #[DataResolver(ChatAgentActivityDataResolver::class, invalidatedBy: [ChatAgentActivityShown::class], throttle: 0)]
    public LiveProp|array $agentActivity;

    /**
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(ChatActivityDataResolver::class)]
    public OptionalProp|array $activity;

    /**
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(ChatSubagentsDataResolver::class)]
    public OptionalProp|array $subagents;

    /**
     * @var list<ChatActivityData>
     */
    #[DataCollectionOf(ChatActivityData::class)]
    #[DataResolver(ChatTerminalDataResolver::class)]
    public OptionalProp|array $terminal;

    /**
     * @var list<ChatFileEditData>
     */
    #[DataCollectionOf(ChatFileEditData::class)]
    #[DataResolver(ChatFileEditsDataResolver::class)]
    public OptionalProp|array $edits;
}
