<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Concerns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Records\Contracts\MomentEvent;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Screens\Attributes\KeptValue;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentMenuData;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Data\ChatConversationData;
use Domain\Chat\Data\ChatDockData;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\AgentMessageStatesResolver;
use Domain\Chat\Http\Resolvers\AgentStartsDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentBarDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentTextResolver;
use Domain\Chat\Http\Resolvers\ChatDockDataResolver;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\NewestChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\SubagentStatesResolver;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\SubagentReloadSignals;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AgentStartsData;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\Optional;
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

    #[Hidden, FromContainer(ChatPolicy::class)]
    public ChatPolicy $policy;

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[KeptValue('inbox')]
    #[DataResolver(ChatAgentBarDataResolver::class, reloadSignals: [
        ChatEvent::class,
        DriverRunShownEvent::class,
        AgentWaitEvent::class,
        PresenceEvent::class,
        AgentStartEvent::class,
    ])]
    public LiveProp|ChatAgentBarData $agentBar;

    /**
     * The agents that get ready for the first time or could not start, read again at each step; none while there is none.
     *
     * @var LiveProp|Option<AgentStartsData>
     */
    #[Optional]
    #[KeptValue('inbox')]
    #[TypeScriptType(Option::class.'<'.AgentStartsData::class.'>')]
    #[DataResolver(AgentStartsDataResolver::class, reloadSignals: [AgentStartEvent::class])]
    public LiveProp|Option $agentStarts;

    #[Hidden, FromContainer(ChatAgentBarDataResolver::class)]
    public ChatAgentBarDataResolver $agentBars;

    #[Hidden, FromContainer(ChatDockDataResolver::class)]
    public ChatDockDataResolver $dockResolver;

    #[Hidden, FromContainer(RecordCardRegistry::class)]
    public RecordCardRegistry $recordCards;

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(SubagentReloadSignals::class)]
    public SubagentReloadSignals $subagentSignals;

    #[Hidden, FromContainer(SubagentStatesResolver::class)]
    public SubagentStatesResolver $subagentsInChat;

    /**
     * The messages and marks of the conversation, a page at a time.
     *
     * @phpstan-var ScrollProp<ChatEntryListData>|ChatEntryListData
     */
    #[KeptValue('inbox')]
    #[DataResolver(ChatEntriesDataResolver::class)]
    public ScrollProp|ChatEntryListData $entries;

    /**
     * What changed among the newest of them, read again as something happens in the chat.
     *
     * @var LiveProp|Option<ChatEntryChangesData>
     */
    #[Optional]
    #[KeptValue('inbox')]
    #[TypeScriptType(Option::class.'<'.ChatEntryChangesData::class.'>')]
    #[DataResolver(NewestChatEntriesDataResolver::class, reloadSignals: [
        ...ChatPageLayout::CONVERSATION_EVENTS,
        MomentEvent::class,
    ])]
    public LiveProp|Option $newestEntries;

    /**
     * What the agents do that the agent of the chat writes with, read again as their runs start and end.
     *
     * @var list<AgentMessageStateData>
     */
    #[KeptValue('inbox')]
    #[DataCollectionOf(AgentMessageStateData::class)]
    #[TypeScriptType('list<'.AgentMessageStateData::class.'>')]
    #[DataResolver(AgentMessageStatesResolver::class, reloadSignals: [DriverRunShownEvent::class, MessageEvent::class])]
    public LiveProp|array $agentMessageStates;

    /**
     * How the subagents are doing that the agent of the chat wrote with last, read again as they start, write and stop.
     *
     * @var list<SubagentStateData>
     */
    #[Computed]
    #[KeptValue('inbox')]
    #[DataCollectionOf(SubagentStateData::class)]
    #[TypeScriptType('list<'.SubagentStateData::class.'>')]
    public LiveProp|array $subagentStates {
        get => DataResolver::liveReadOf($this->subagentsInChat->resolve(...), $this->subagentSignals->all());
    }

    /**
     * The agent's latest commands; each next one comes with a broadcast of them all.
     *
     * @var list<ChatAgentActivityData>
     */
    #[KeptValue('inbox')]
    #[DataCollectionOf(ChatAgentActivityData::class)]
    #[TypeScriptType('list<'.ChatAgentActivityData::class.'>')]
    #[DataResolver(ChatAgentActivityDataResolver::class)]
    public ClosureLazy|array $agentActivity;

    /**
     * What the agent is thinking or answering, read again as its turn starts and ends; its next words come with each
     * broadcast.
     *
     * @var LiveProp|Option<ChatAgentTextData>
     */
    #[KeptValue('inbox')]
    #[TypeScriptType(Option::class.'<'.ChatAgentTextData::class.'>')]
    #[DataResolver(ChatAgentTextResolver::class, reloadSignals: [DriverRunShownEvent::class])]
    public LiveProp|Option $agentText;

    /**
     * The cards docked above the message box, read again when a card is docked, pinned or closed, or its record changes.
     */
    #[Computed]
    #[KeptValue('inbox')]
    public LiveProp|ChatDockData $dock {
        get => DataResolver::liveReadOf($this->dockResolver->resolve(...), [
            DockItemEvent::class,
            ...$this->recordCards->eventGroupsOf($this->dockResolver->dockedRecords()),
        ]);
    }

    /**
     * The menu of the chat's agent below the message box, read again when the agent, its runs or the chat's members
     * change; none for a chat without an agent.
     *
     * @var LiveProp|Option<ChatAgentMenuData>
     */
    #[Computed]
    #[Optional]
    #[KeptValue('inbox')]
    #[TypeScriptType(Option::class.'<'.ChatAgentMenuData::class.'>')]
    public LiveProp|Option $agentMenu {
        get => DataResolver::liveReadAt($this->agentMenuOf(...), [
            AgentEvent::class,
            InboxEvent::class,
            DriverRunShownEvent::class,
        ], $this->chatRequest->place());
    }

    /**
     * Which chat the conversation is and its texts.
     */
    #[Computed]
    #[KeptValue('inbox')]
    public ClosureLazy|ChatConversationData $conversation {
        get => Lazy::closure($this->conversationOf(...));
    }

    /**
     * Builds the menu of the chat's agent, or none for a chat without an agent.
     *
     * @return Option<ChatAgentMenuData>
     */
    private function agentMenuOf(): Option
    {
        // Someone who reads along has nothing to choose for the agent.
        return $this->agentBars->agent()
            ->filter(fn (): bool => $this->policy->write($this->chatRequest->recordId()))
            ->map(static fn (ChatAgentData $agent): ChatAgentMenuData => ChatAgentMenuData::from(['agent' => $agent]));
    }

    /**
     * Builds the conversation of the chat the address names.
     */
    private function conversationOf(): ChatConversationData
    {
        $inbox = $this->chatRequest->record();
        $mayWrite = $this->policy->write($inbox->id);

        return ChatConversationData::builder()
            ->key($inbox->id)
            ->title($inbox->label)
            ->reactions(array_column(Reaction::cases(), 'value'))
            ->messageControls(MessageMenu::controls($mayWrite))
            ->emptyText(__('chat.has_conversation.conversation_of.empty_text'))
            ->composerPlaceholder(__('chat.has_conversation.conversation_of.composer_placeholder'))
            ->sendLabel(__('chat.has_conversation.conversation_of.send_label'))
            ->markDialog(DialogReferenceData::to(MarkDialog::class))
            ->mayWrite($mayWrite)
            ->build();
    }
}
