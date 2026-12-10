<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Data\RunningCommandData;
use App\Deprecated\Http\LiveEventList;
use App\Deprecated\Http\PagePropertySet;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Deprecated\Http\Pages\PageObject;
use Domain\Chat\Data\AgentLogLineData;
use Domain\Chat\Data\ChatMembersData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ConversationHeaderData;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Data\TurnThinkingData;
use Domain\Chat\Http\ChatLiveEventList;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatDebugLinesDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatMembersDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatRunningCommandDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatSubagentsDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatUnreadCountDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ConversationHeaderDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\LatestChatMessageIdDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ThinkingDataResolver;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Support\ChatScrollSource;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat: the chat window of the inbox its address names, kept current on the agents' activity.
 *
 * @deprecated
 */
#[TypeScript]
class ChatPage extends PageObject implements ChildPageProvider
{
    use HasChatScroll;

    public const string COMPONENT = 'chat/Chat';

    public const string ROUTE = 'chat.show';

    #[Computed]
    public ClosureLazy|ChatPanelData|null $panel {
        get => Lazy::closure(fn () => null);
    }

    /**
     * @param  LiveProp|list<TurnThinkingData>  $thinking
     * @param  OptionalProp|list<AgentLogLineData>  $debugLines  The diagnostics, read only when the viewer asks.
     */
    public function __construct(
        #[DataResolver(ConversationHeaderDataResolver::class, invalidatedBy: LiveEventList::AGENT_ACTIVITY)]
        public readonly LiveProp|ConversationHeaderData $conversation,
        #[DataResolver(
            ChatMembersDataResolver::class,
            invalidatedBy: ChatLiveEventList::CHAT_MEMBERS,
            subjectRequest: ChatRequest::class,
        )]
        public readonly LiveProp|ChatMembersData|null $members,
        #[DataResolver(
            ChatUnreadCountDataResolver::class,
            invalidatedBy: ChatLiveEventList::CHAT_UNREAD,
            subjectRequest: ChatRequest::class,
        )]
        public readonly LiveProp|int|null $unreadCount,
        #[DataResolver(
            ChatRunningCommandDataResolver::class,
            invalidatedBy: ChatLiveEventList::CHAT_COMMAND,
            subjectRequest: ChatRequest::class,
        )]
        public readonly LiveProp|RunningCommandData|null $runningCommand,
        #[DataCollectionOf(AgentLogLineData::class), DataResolver(ChatDebugLinesDataResolver::class)]
        public readonly OptionalProp|array $debugLines,
        #[DataResolver(ChatSubagentsDataResolver::class, invalidatedBy: LiveEventList::AGENT_ACTIVITY)]
        public readonly LiveProp|SubagentsData $subagents,
        #[DataCollectionOf(TurnThinkingData::class), DataResolver(ThinkingDataResolver::class, invalidatedBy: LiveEventList::TURN_THINKING)]
        public readonly LiveProp|array $thinking,
        #[DataResolver(LatestChatMessageIdDataResolver::class, invalidatedBy: ChatLiveEventList::CHAT_MESSAGES)]
        public readonly LiveProp|string|null $latestChatMessageId = null,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The scroll values of the occurrences this visit names.
     */
    protected function contributePageProperties(PagePropertySet $fields): void
    {
        $fields->add(ChatScrollSource::class, $this->scroll->properties());
    }

    protected function tabTitle(): string
    {
        return 'Chat';
    }
}
