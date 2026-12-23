<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Concerns;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Broadcasts\ChatAgentUsageShown;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Chat\Data\AgentStartsData;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentMenuData;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Data\ChatAgentUsageData;
use Domain\Chat\Data\ChatConversationData;
use Domain\Chat\Data\ChatDockData;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Data\MissedReplyData;
use Domain\Chat\Data\SubagentStateData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Events\SubagentWorkEvent;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\AgentMessageStatesResolver;
use Domain\Chat\Http\Resolvers\AgentStartsDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentBarDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentTextResolver;
use Domain\Chat\Http\Resolvers\ChatDockDataResolver;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\MissedRepliesResolver;
use Domain\Chat\Http\Resolvers\NewestChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\SubagentStatesResolver;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\ChatAgentUsageReader;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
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

    #[Computed]
    public LiveProp|ChatAgentBarData $agentBar {
        get => DataResolver::liveReadOfNamedEvents($this->agentBars->resolve(...), $this->agentBarEvents(...));
    }

    /**
     * The current turn's stop action, sent with the broadcast when the turn changes.
     *
     * @var LiveProp|Option<ChatStopData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatStopData::class.'>')]
    public LiveProp|Option $agentStop {
        get => DataResolver::liveReadOfNamedEvents(
            $this->agentBars->stopInChat(...),
            $this->agentStopEvents(...),
        );
    }

    /**
     * The agents that get ready for the first time or could not start, read again at each step; none while there is none.
     *
     * @var LiveProp|Option<AgentStartsData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.AgentStartsData::class.'>')]
    public LiveProp|Option $agentStarts {
        get => DataResolver::liveReadAt(
            $this->starts->resolve(...),
            [AgentStartEvent::class],
            $this->chatRequest->place(),
        );
    }

    #[Hidden, FromContainer(AgentStartsDataResolver::class)]
    public AgentStartsDataResolver $starts;

    #[Hidden, FromContainer(ChatAgentBarDataResolver::class)]
    public ChatAgentBarDataResolver $agentBars;

    #[Hidden, FromContainer(ChatDockDataResolver::class)]
    public ChatDockDataResolver $dockResolver;

    #[Hidden, FromContainer(RecordCardRegistry::class)]
    public RecordCardRegistry $recordCards;

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(SubagentStatesResolver::class)]
    public SubagentStatesResolver $subagentsInChat;

    #[Hidden, FromContainer(NewestChatEntriesDataResolver::class)]
    public NewestChatEntriesDataResolver $newest;

    #[Hidden, FromContainer(MissedRepliesResolver::class)]
    public MissedRepliesResolver $missed;

    #[Hidden, FromContainer(AgentMessageStatesResolver::class)]
    public AgentMessageStatesResolver $messageStates;

    /**
     * The messages and marks of the conversation, a page at a time.
     *
     * @phpstan-var ScrollProp<ChatEntryListData>|ChatEntryListData
     */
    #[DataResolver(ChatEntriesDataResolver::class)]
    public ScrollProp|ChatEntryListData $entries;

    /**
     * What changed among the newest of them, read again as something happens in the chat or in a record they show.
     *
     * @var LiveProp|Option<ChatEntryChangesData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatEntryChangesData::class.'>')]
    public LiveProp|Option $newestEntries {
        get => DataResolver::liveReadOfNamedEvents($this->newest->resolve(...), $this->newest->reloadEvents(...));
    }

    /**
     * The replies to the viewer that were not on the screen yet, read again as messages come and go.
     *
     * @var list<MissedReplyData>
     */
    #[Computed]
    #[DataCollectionOf(MissedReplyData::class)]
    #[TypeScriptType('list<'.MissedReplyData::class.'>')]
    public LiveProp|array $missedReplies {
        get => DataResolver::liveReadAt(
            $this->missed->resolve(...),
            [MessageEvent::class],
            $this->chatRequest->place(),
        );
    }

    /**
     * What the agents do that the agent of the chat writes with, read again as their runs start and end.
     *
     * @var list<AgentMessageStateData>
     */
    #[Computed]
    #[DataCollectionOf(AgentMessageStateData::class)]
    #[TypeScriptType('list<'.AgentMessageStateData::class.'>')]
    public LiveProp|array $agentMessageStates {
        get => DataResolver::liveReadOfNamedEvents(
            $this->messageStates->resolve(...),
            $this->messageStates->reloadEvents(...),
        );
    }

    /**
     * How the subagents are doing that the agent of the chat wrote with last, read again as they start, write and stop.
     *
     * @var list<SubagentStateData>
     */
    #[Computed]
    #[DataCollectionOf(SubagentStateData::class)]
    #[TypeScriptType('list<'.SubagentStateData::class.'>')]
    public LiveProp|array $subagentStates {
        get => DataResolver::liveReadAt(
            $this->subagentsInChat->resolve(...),
            [SubagentWorkEvent::class],
            $this->chatRequest->place(),
        );
    }

    /**
     * The agent's latest commands; each next one comes with a broadcast of them all.
     *
     * @var list<ChatAgentActivityData>
     */
    #[DataCollectionOf(ChatAgentActivityData::class)]
    #[DataResolver(ChatAgentActivityDataResolver::class)]
    #[TypeScriptType('list<'.ChatAgentActivityData::class.'>')]
    public ClosureLazy|array $agentActivity;

    /**
     * What the agent is thinking or answering, read again as its turn starts and ends; its next words come with each
     * broadcast.
     *
     * @var LiveProp|Option<ChatAgentTextData>
     */
    #[TypeScriptType(Option::class.'<'.ChatAgentTextData::class.'>')]
    #[DataResolver(ChatAgentTextResolver::class, reloadSignals: [DriverRunShownEvent::class])]
    public LiveProp|Option $agentText;

    /**
     * The cards docked above the message box, read again when a card is docked, pinned or closed, or its record changes.
     */
    #[Computed]
    public LiveProp|ChatDockData $dock {
        get => DataResolver::liveReadOfNamedEvents($this->dockResolver->resolve(...), $this->dockEvents(...));
    }

    /**
     * The menu of the chat's agent below the message box, read again when the agent, its runs or the chat's members
     * change; none for a chat without an agent.
     *
     * @var LiveProp|Option<ChatAgentMenuData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatAgentMenuData::class.'>')]
    public LiveProp|Option $agentMenu {
        get => DataResolver::liveReadOfNamedEvents($this->agentMenuOf(...), $this->agentMenuEvents(...));
    }

    /**
     * What the chat's agent has in use, sent with each broadcast of it; none while it reports nothing.
     *
     * @var LiveProp|Option<ChatAgentUsageData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatAgentUsageData::class.'>')]
    public LiveProp|Option $agentUsage {
        get => DataResolver::liveReadOfNamedEvents($this->agentUsageOf(...), $this->agentUsageEvents(...));
    }

    #[Hidden, FromContainer(ChatAgentUsageReader::class)]
    public ChatAgentUsageReader $agentUsages;

    /**
     * Which chat the conversation is and its texts.
     */
    #[Computed]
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
     * What the chat's agent has in use; none for someone who reads along, or for a chat without an agent.
     *
     * @return Option<ChatAgentUsageData>
     */
    private function agentUsageOf(): Option
    {
        return $this->agentBars->agentInChat()
            ->filter(fn (): bool => $this->policy->write($this->chatRequest->recordId()))
            ->flatMap($this->agentUsages->usageOf(...));
    }

    /**
     * The usage payload, and the signals of another agent in the chat or another account of the agent.
     *
     * @return list<string>
     */
    private function agentUsageEvents(): array
    {
        return [
            '.'.ChatAgentUsageShown::nameAt($this->chatRequest->runSubject()),
            DataResolver::broadcastNameAt(InboxEvent::class, $this->chatRequest->place()),
            ...$this->agentEvents(AgentEvent::class),
        ];
    }

    /**
     * Changes to this dock and to the records it displays.
     *
     * @return list<string>
     */
    private function dockEvents(): array
    {
        $dock = DataResolver::broadcastNameAt(DockItemEvent::class, $this->chatRequest->place());

        return [$dock, ...$this->recordCards->eventsOf($this->dockResolver->dockedRecords())];
    }

    /**
     * Changes to the bar's resting status and the agent's details.
     *
     * @return list<string>
     */
    private function agentBarEvents(): array
    {
        $ofChat = [ChatEvent::class, InboxEvent::class, MessageEvent::class, AgentStartEvent::class];
        $ofAgent = [AgentEvent::class, AgentWaitChangeEvent::class, PresenceEvent::class];

        return [
            ...DataResolver::broadcastNamesAt($ofChat, [$this->chatRequest->place()]),
            ...$this->agentEvents(...$ofAgent),
        ];
    }

    /**
     * The turn payload for chat members and the signals that can make its snapshot stale.
     *
     * @return list<string>
     */
    private function agentStopEvents(): array
    {
        $inbox = $this->chatRequest->record();
        $place = $this->chatRequest->place();
        $viewer = $this->current->actor();
        $events = [
            DataResolver::broadcastNameAt(InboxEvent::class, $place),
            ...$this->agentEvents(PresenceEvent::class),
        ];

        if (! in_array($viewer->actorId(), $inbox->memberActorIds(), true)) {
            $events[] = DataResolver::broadcastNameAt(DriverRunShownEvent::class, $place);

            return $events;
        }

        $events[] = '.'.ChatAgentTurnShown::nameAt($this->chatRequest->runSubject());

        $local = $this->agentBars->agentInChat()
            ->filterNot(static fn (AgentContract $agent): bool => $agent->worksInAgentContainer);

        if ($local->isDefined()) {
            $events[] = DataResolver::broadcastNameAt(ChatEvent::class, $place);
        }

        return $events;
    }

    /**
     * The menu of the agent changes with the agent itself, its runs in the chat and who is in it.
     *
     * @return list<string>
     */
    private function agentMenuEvents(): array
    {
        return [
            ...DataResolver::broadcastNamesAt(
                [InboxEvent::class, DriverRunShownEvent::class],
                [$this->chatRequest->place()],
            ),
            ...$this->agentEvents(AgentEvent::class),
        ];
    }

    /**
     * The event groups as they happen to the agent of the chat; none in a chat without one.
     *
     * @param  class-string  ...$groups
     * @return list<string>
     */
    private function agentEvents(string ...$groups): array
    {
        $events = [];

        foreach ($this->agentBars->agentInChat() as $agent) {
            $actor = new RecordReference('actor', $agent->actorId);
            $events = DataResolver::broadcastNamesAt(array_values($groups), [$actor]);
        }

        return $events;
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
