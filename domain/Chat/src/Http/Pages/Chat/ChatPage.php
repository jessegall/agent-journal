<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Http\Attributes\DataResolver;
use App\Http\LiveEventList;
use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Http\Pages\PageObject;
use App\Http\PagePropertySet;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\SubagentsData;
use Domain\Chat\Data\TurnThinkingData;
use Domain\Chat\Http\ChatLiveEventList;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatSubagentsDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatWindowDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\LatestChatMessageIdDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\ThinkingDataResolver;
use Domain\Chat\Http\Support\ChatScrollSource;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat: the chat window of the inbox its address names, kept current on the agents' activity.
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
     */
    public function __construct(
        #[DataResolver(ChatWindowDataResolver::class, invalidatedBy: LiveEventList::AGENT_ACTIVITY)]
        public readonly LiveProp|ChatData $chat,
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
