<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Shell\Events\ProcessEvent;
use App\Http\Attributes\DataResolver;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Pages\PageObject;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\ChatSubject;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\ChatAgentActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentBarDataResolver;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\LiveProp;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The page object every chat page extends: the tabs of the viewer's chats, the conversation of one and the panels that
 * open beside it, each a child page at an address of its own.
 */
abstract class ChatPageLayout extends PageObject
{
    /**
     * The most chats the tab bar shows.
     */
    private const int TAB_LIMIT = 12;

    /**
     * The event groups that change the conversation, and with it what a panel beside it shows.
     */
    public const array CONVERSATION_EVENTS = [
        InboxEvent::class,
        MessageEvent::class,
        ChatEvent::class,
        ProcessEvent::class,
    ];

    /**
     * The events that change what the page shows around the conversation.
     */
    private const array LAYOUT_EVENTS = [
        MessageEvent::class,
        ChatEvent::class,
        DriverRunEvent::class,
    ];

    #[Hidden, FromContainer(InboxesStore::class)]
    public InboxesStore $inboxes;

    #[Hidden, FromContainer(AgentsStore::class)]
    public AgentsStore $agents;

    #[Hidden, FromContainer(DriverRegistry::class)]
    public DriverRegistry $drivers;

    #[Hidden, FromContainer(DriverRunStore::class)]
    public DriverRunStore $runs;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    #[Hidden, FromContainer(ChildPageRegistry::class)]
    public ChildPageRegistry $childPages;

    /**
     * @var list<ChatEntryData>
     */
    #[DataCollectionOf(ChatEntryData::class)]
    #[DataResolver(ChatEntriesDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|array $entries;

    #[DataResolver(ChatAgentBarDataResolver::class, invalidatedBy: [
        ChatEvent::class,
        DriverRunEvent::class,
        AgentWaitEvent::class,
        PresenceEvent::class,
    ])]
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
     * What the page shows around the conversation: its tabs, the composer's texts and the panels, reloaded when a
     * message in any of the viewer's chats is written or read, so the tabs' unread counts follow.
     */
    #[Computed]
    public LiveProp|ChatLayoutData $layout {
        get => DataResolver::liveReadOf($this->layoutOf(...), self::LAYOUT_EVENTS);
    }

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'chat/Chat';
    }

    /**
     * The key of the panel the page shows beside the conversation; none for the chat alone.
     *
     * @return Option<string>
     */
    protected function openPanelKey(): Option
    {
        return None::create();
    }

    /**
     * The panels that open beside the conversation: every child page a domain registered for a chat with a panel.
     *
     * @return list<ChatPanelData>
     */
    private function panelsOf(string $inboxId): array
    {
        $pages = $this->childPages->childrenOf(ChatPanelPageLayout::class);
        $panels = [];

        foreach ($pages as $page) {
            $panels[] = ChatPanelData::ofPage($page, $inboxId);
        }

        return $panels;
    }

    /**
     * Builds what the page shows around the conversation.
     */
    private function layoutOf(): ChatLayoutData
    {
        $inbox = $this->chatRequest->record();
        $viewer = $this->current->actor();
        $tabs = $this->tabsOf($viewer);
        $listHref = route('chats.index');
        $unreadIds = $this->inboxes->unreadMessageIdsOf($inbox->id, $viewer);
        $firstUnreadKey = Option::fromArraysValue($unreadIds, 0);
        $panels = $this->panelsOf($inbox->id);
        $closePanelHref = route('chats.show', ['inbox' => $inbox->id]);

        return ChatLayoutData::builder()
            ->title($inbox->label)
            ->tabs($tabs)
            ->currentKey($inbox->id)
            ->tabsLabel('Open chats')
            ->listLabel('All chats')
            ->listHref($listHref)
            ->firstUnreadKey($firstUnreadKey)
            ->emptyText('No messages yet. Write the first one below.')
            ->composerPlaceholder('Write a message')
            ->sendLabel('Send')
            ->panels($panels)
            ->openPanelKey($this->openPanelKey())
            ->closePanelHref($closePanelHref)
            ->closePanelLabel('Close the panel')
            ->inspectorLabel('Inspector')
            ->inputLabel('Input')
            ->outputLabel('Output')
            ->noOutputText('No output yet.')
            ->markWhenLabel('When')
            ->markSegmentsLabel('Each part and how long it ran')
            ->reactions(array_column(Reaction::cases(), 'value'))
            ->widthLabel('Width of the chat')
            ->newChatLabel('New chat')
            ->newChatHref(route('chats.new'))
            ->build();
    }

    /**
     * The chats the actor is in, as the chat page's tabs: the newest few whose tab the actor did not close, oldest first,
     * so a new chat is the last tab.
     *
     * @return list<ChatTabData>
     */
    private function tabsOf(Actor $actor): array
    {
        $inboxes = $this->inboxes->newestShownWithUnreadCounts($actor, self::TAB_LIMIT);
        /**
         * @var list<string> $inboxIds
         */
        $inboxIds = $inboxes->modelKeys();
        $subjects = array_map(ChatSubject::of(...), $inboxIds);
        $workingSubjects = $this->runs->workingSubjectsOf($subjects);
        /**
         * @var list<string> $memberIds
         */
        $memberIds = $inboxes->flatMap->memberActorIds()->unique()->values()->all();
        $agentsByActorId = $this->agents->forActorIds($memberIds)->keyBy('actor_id')->all();
        $tabs = [];

        foreach (array_reverse($inboxes->all()) as $inbox) {
            $agent = self::agentOf($inbox, $agentsByActorId);
            $mark = $agent->map(fn (Agent $chatAgent): DriverMarkData => $this->drivers->markOf($chatAgent->driver));
            $isWorking = in_array(ChatSubject::of($inbox->id), $workingSubjects, true);
            $tabs[] = ChatTabData::ofInbox($inbox, $mark, $isWorking);
        }

        return $tabs;
    }

    /**
     * The first agent among the inbox's members; none for an inbox without one.
     *
     * @param  array<string, Agent>  $agentsByActorId
     * @return Option<Agent>
     */
    private static function agentOf(Inbox $inbox, array $agentsByActorId): Option
    {
        $memberIds = array_flip($inbox->memberActorIds());
        $memberAgents = array_values(array_intersect_key($agentsByActorId, $memberIds));

        return Option::fromArraysValue($memberAgents, 0);
    }
}
