<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Concerns;

use App\Engine\Actors\CurrentActor;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Http\Attributes\DataResolver;
use App\Http\RecordCards\RecordCardRegistry;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Data\ChildScreenTabData;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatConversationData;
use Domain\Chat\Data\ChatDockData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\ChatAgentActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentBarDataResolver;
use Domain\Chat\Http\Resolvers\ChatDockDataResolver;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\MarkDialogResolver;
use Domain\Chat\Http\Resolvers\NewestChatEntriesDataResolver;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * A page that holds the conversation of the chat its address names: the chat's own page, or a panel of another page. The
 * page holds the entries, the newest of them, the agent's activity and the one mark whose dialog is open.
 */
trait HasConversation
{
    #[Hidden, FromContainer(InboxesApi::class)]
    public InboxesApi $inboxes;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[DataResolver(ChatAgentBarDataResolver::class, invalidatedBy: [
        ChatEvent::class,
        DriverRunEvent::class,
        AgentWaitEvent::class,
        PresenceEvent::class,
    ])]
    public LiveProp|ChatAgentBarData $agentBar;

    #[Hidden, FromContainer(ChatDockDataResolver::class)]
    public ChatDockDataResolver $dockResolver;

    #[Hidden, FromContainer(RecordCardRegistry::class)]
    public RecordCardRegistry $recordCards;

    /**
     * The messages and marks of the conversation, a page at a time.
     *
     * @phpstan-var ScrollProp<ChatEntryListData>|ChatEntryListData
     */
    #[DataResolver(ChatEntriesDataResolver::class)]
    public ScrollProp|ChatEntryListData $entries;

    /**
     * The newest of them, read again as something happens in the chat.
     */
    #[DataResolver(NewestChatEntriesDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|ChatEntryListData|null $newestEntries;

    /**
     * The agent's latest commands, each broadcast delivering them without a reload, unthrottled.
     *
     * @var list<ChatAgentActivityData>
     */
    #[DataCollectionOf(ChatAgentActivityData::class)]
    #[TypeScriptType('list<'.ChatAgentActivityData::class.'>')]
    #[DataResolver(ChatAgentActivityDataResolver::class, invalidatedBy: [ChatAgentActivityShown::class], throttle: 0)]
    public LiveProp|array $agentActivity;

    /**
     * What the one mark whose dialog opened shows the viewer, read only then.
     */
    #[DataResolver(MarkDialogResolver::class)]
    public OptionalProp|MarkDialogData $markDialog;

    /**
     * The cards docked above the message box, read again when a card is docked, pinned or closed, or its record changes.
     */
    #[Computed]
    public LiveProp|ChatDockData $dock {
        get => DataResolver::liveReadOf($this->dockResolver->resolve(...), [
            DockItemEvent::class,
            ...$this->recordCards->eventGroups(),
        ]);
    }

    /**
     * Which chat the conversation is, its texts and the panels its agent's menu opens.
     */
    #[Computed]
    public ClosureLazy|ChatConversationData $conversation {
        get => Lazy::closure($this->conversationOf(...));
    }

    /**
     * The panel the Open panel button opens beside the conversation: the first of the chat's panels; none while one
     * shows.
     *
     * @return Option<ChildScreenTabData>
     */
    protected function panelOpener(): Option
    {
        if ($this->isPanelShown()) {
            return None::create();
        }

        $tabs = $this->childScreens->tabsOf(ChatPanelPageLayout::class, ['inbox' => $this->chatRequest->recordId()]);

        return Option::fromValue($tabs[0] ?? null);
    }

    /**
     * Whether a panel shows beside the conversation now; a page that holds one says so.
     */
    protected function isPanelShown(): bool
    {
        return false;
    }

    /**
     * Builds the conversation of the chat the address names.
     */
    private function conversationOf(): ChatConversationData
    {
        $inbox = $this->chatRequest->record();
        $firstUnread = $this->chatRequest->firstUnreadMessage();

        return ChatConversationData::builder()
            ->key($inbox->id)
            ->title($inbox->label)
            ->firstUnreadKey($firstUnread->map(static fn (Message $message): string => $message->id))
            ->panelOpener($this->panelOpener())
            ->panelOpenerLabel(__('chat.has_conversation.conversation_of.panel_opener_label'))
            ->reactions(array_column(Reaction::cases(), 'value'))
            ->messageControls(MessageMenu::controls())
            ->emptyText(__('chat.has_conversation.conversation_of.empty_text'))
            ->composerPlaceholder(__('chat.has_conversation.conversation_of.composer_placeholder'))
            ->sendLabel(__('chat.has_conversation.conversation_of.send_label'))
            ->build();
    }
}
