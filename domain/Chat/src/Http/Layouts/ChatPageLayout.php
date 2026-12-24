<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\ChildCardRegistry;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Contracts\RootPageLayout;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\ChildCardBadgeData;
use App\Http\Screens\Data\ChildCardData;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use Domain\Chat\Contracts\AutomationDraftChoices;
use Domain\Chat\Contracts\ChatNoticeSource;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Data\ChatAutomationChoicesData;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ChatPinData;
use Domain\Chat\Data\ChatSwitcherData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Events\ChatPinEvent;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\Chat\Http\Menus\ChatCardActions;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\ChatPinsDataResolver;
use Domain\Chat\Http\Resolvers\ChatSwitcherResolver;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatCardPlaces;
use Domain\Chat\Support\ChatTabReader;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageContentEvent;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The page object every chat page extends: the tabs of the viewer's chats, the conversation of one and the panels that
 * open beside it, each a child page at an address of its own.
 */
#[Dialog(MarkDialog::class)]
abstract class ChatPageLayout extends PageObject implements RootPageLayout, Screen
{
    use HasConversation;

    /**
     * The event groups that change the conversation as they happen in the chat. The steps of its agents are not among
     * them: the broadcast of a step brings its line.
     */
    public const array CONVERSATION_EVENTS = [InboxEvent::class, MessageEvent::class, ChatEvent::class];

    /**
     * The event groups that change a panel beside the chat that lists the steps of its agents.
     */
    public const array STEP_EVENTS = [...self::CONVERSATION_EVENTS, ChatStepEvent::class];

    /**
     * The tabs of the viewer's chats, read once for the request.
     *
     * @var list<ChatTabData>
     */
    private array $chatTabs;

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[Hidden, FromContainer(RecordCardRegistry::class)]
    public RecordCardRegistry $recordCards;

    #[Hidden, FromContainer(ChatAgentReader::class)]
    public ChatAgentReader $chatAgents;

    #[Hidden, FromContainer(ChatTabReader::class)]
    public ChatTabReader $tabs;

    #[Hidden, FromContainer(ChatPinsDataResolver::class)]
    public ChatPinsDataResolver $pinsResolver;

    #[Hidden, FromContainer(DriverRunStore::class)]
    public DriverRunStore $runs;

    #[Hidden, FromContainer(ChildCardRegistry::class)]
    public ChildCardRegistry $childCards;

    #[Hidden, FromContainer(Journal::class)]
    public Journal $journal;

    /**
     * The choices the composer may use when it offers to create an automation.
     *
     * @var ClosureLazy|Option<ChatAutomationChoicesData>
     */
    #[Computed]
    public ClosureLazy|Option $automationChoices {
        get => DataResolver::lazyReadOf($this->automationChoicesOfChat(...));
    }

    /**
     * The chats the list under the open chat's tab shows, read when the list opens and again for the words typed in it.
     */
    #[DataResolver(ChatSwitcherResolver::class)]
    public OptionalProp|ChatSwitcherData $chatSwitcher;

    /**
     * What is pinned at the top of the chat, read again when something is pinned or closed, or what a pin opens changes.
     *
     * @var LiveProp|list<ChatPinData>
     */
    #[Computed]
    #[DataCollectionOf(ChatPinData::class)]
    #[TypeScriptType('list<'.ChatPinData::class.'>')]
    public LiveProp|array $pins {
        get => DataResolver::liveReadOfNamedEvents($this->pinsResolver->resolve(...), fn (): array => [
            ...DataResolver::broadcastNamesAt(
                [ChatPinEvent::class, MessageContentEvent::class],
                [$this->chatRequest->place()],
            ),
            ...$this->recordCards->eventsOf($this->pinsResolver->pinnedRecords()),
        ]);
    }

    /**
     * What the page shows around the conversation: its tabs and the composer's texts, reloaded when a
     * message in any of the viewer's chats is written or read, or a chat gets another name.
     */
    #[Computed]
    public LiveProp|ChatLayoutData $layout {
        get => DataResolver::liveReadOfNamedEvents($this->layoutOf(...), $this->layoutEvents(...));
    }

    /**
     * The floating cards the bar of the chat opens, each with its button.
     *
     * @var ClosureLazy|list<ChildCardData>
     */
    #[Computed]
    #[DataCollectionOf(ChildCardData::class)]
    #[TypeScriptType('list<'.ChildCardData::class.'>')]
    public ClosureLazy|array $cards {
        get => Lazy::closure($this->cardsOfChat(...));
    }

    /**
     * What the button of each card shows, by the key of the card, read again when something in a card changes.
     *
     * @var LiveProp|array<string, ChildCardBadgeData>
     */
    #[Computed]
    #[TypeScriptType('array<string, '.ChildCardBadgeData::class.'>')]
    public LiveProp|array $cardBadges {
        get => DataResolver::liveReadAt(
            fn (): array => $this->childCards->badgesOf(ChatCard::class),
            $this->childCards->badgeSignalsOf(ChatCard::class),
            $this->chatRequest->place(),
        );
    }

    /**
     * What each card holds, by its key: read when it opens, and kept up to date while it is open.
     *
     * @var OptionalProp|array<string, mixed>
     */
    #[Computed]
    #[LiteralTypeScriptType('Record<string, Record<string, unknown> | undefined>')]
    public OptionalProp|array $cardContents {
        get => $this->childCards->contentsOf(ChatCard::class);
    }

    /**
     * The panel beside the conversation, with the child pages of the chat as its tabs, the open one named.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure(fn (): PagePanelData => $this->panelOf($this->chatRequest->recordId()));
    }

    /**
     * What the open panel keeps its choices under and shows while it is empty; none while no panel is open.
     *
     * @var ClosureLazy|Option<ChatPanelData>
     */
    #[Computed]
    public ClosureLazy|Option $openPanel {
        get => DataResolver::lazyReadOf(fn (): Option => $this->openPanelPage()->map(ChatPanelData::ofPage(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'chat/Chat';
    }

    /**
     * The panel the page shows beside the conversation; none for the chat alone.
     *
     * @return Option<class-string<ChatPanelPageLayout>>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
    }

    /**
     * The command that opens the chat's terminal again.
     */
    private static function offlineCommandOf(InboxContract $inbox): string
    {
        return __('chat.layout_of.offline_command', ['chat' => $inbox->id]);
    }

    /**
     * Builds what the page shows around the conversation.
     */
    private function layoutOf(): ChatLayoutData
    {
        $inbox = $this->chatRequest->record();
        $listHref = route('chats.index');
        $offlineNotice = $this->offlineNoticeOf($inbox)->orElse($this->terminalNoticeOf($inbox));

        return ChatLayoutData::builder()
            ->title($inbox->label)
            ->tabs($this->chatTabs())
            ->currentKey($inbox->id)
            ->tabsLabel(__('chat.layout_of.tabs_label'))
            ->listHref($listHref)
            ->contextMenu(MenuReferenceData::to(ChatMenu::class, $inbox->id))
            ->menuSubject(__('chat.toolbar.menu_subject'))
            ->inputLabel(__('chat.layout_of.input_label'))
            ->outputLabel(__('chat.layout_of.output_label'))
            ->noOutputText(__('chat.layout_of.no_output_text'))
            ->offlineNotice($offlineNotice)
            ->offlineCommand($offlineNotice->map(static fn (): string => self::offlineCommandOf($inbox)))
            ->build();
    }

    /**
     * Changes to the tabs of the viewer's chats and to the run of the open chat.
     *
     * @return list<string>
     */
    private function layoutEvents(): array
    {
        return [
            ...$this->tabs->reloadEventsOf($this->current->actor(), $this->chatTabs()),
            DataResolver::broadcastNameAt(DriverRunShownEvent::class, $this->chatRequest->place()),
        ];
    }

    /**
     * The tabs of the viewer's chats, with the open one among them.
     *
     * @return list<ChatTabData>
     */
    private function chatTabs(): array
    {
        return $this->chatTabs ??= $this->tabs->tabsOf($this->current->actor(), $this->chatRequest->recordId());
    }

    /**
     * The page's own menu with the chat's panels and cards, so they open from a right click.
     */
    #[Override]
    public function menuGroups(): array
    {
        $panels = array_map(self::panelActionOf(...), $this->panels());

        return [
            ...parent::menuGroups(),
            MenuGroupData::ofActions('panels', $panels),
            ChatCardActions::groupOf($this->cardsOfChat()),
        ];
    }

    /**
     * The floating cards of the chat, with the one its address names open from the start.
     *
     * @return list<ChildCardData>
     */
    private function cardsOfChat(): array
    {
        $parameters = ['inbox' => $this->chatRequest->recordId()];

        $cards = $this->childCards->cardsOf(ChatCard::class, $parameters, $this->chatRequest->cardKey());

        return ChatCardPlaces::placeAll($cards, $this->current->actor());
    }

    /**
     * The automation choices if the chat has a provider for them.
     *
     * @return Option<ChatAutomationChoicesData>
     */
    private function automationChoicesOfChat(): Option
    {
        $sources = $this->journal->extensions()->implementing(AutomationDraftChoices::class);

        foreach ($sources->make() as $source) {
            return $source->draftChoices();
        }

        return new None();
    }

    /**
     * The chat's child pages, which open beside it on its own page.
     *
     * @return list<ChildScreenTabData>
     */
    private function panels(): array
    {
        $inboxId = $this->chatRequest->recordId();

        return $this->childScreens->tabsOf(ChatPanelPageLayout::class, ['inbox' => $inboxId]);
    }

    /**
     * The action that opens a panel beside the chat.
     */
    private static function panelActionOf(ChildScreenTabData $panel): PageActionData
    {
        return PageActionData::visit($panel->label, $panel->href)->withIcon($panel->icon);
    }

    /**
     * The panel beside the conversation, with the child pages of the chat and the cards the viewer moved there as its tabs,
     * the open one named.
     */
    private function panelOf(string $inboxId): PagePanelData
    {
        $cards = array_filter($this->cardsOfChat(), static fn (ChildCardData $card): bool => $card->isTab());

        $panel = $this->childScreens->panelOf(
            ChatPanelPageLayout::class,
            'chat',
            __('chat.panel_of.label'),
            ['inbox' => $inboxId],
            'chats.show',
            $this->openPanelPage(),
        );

        return $panel->withCards(array_values($cards));
    }

    /**
     * What the chat says while its agent works in a terminal that is not open; none otherwise.
     *
     * @param  InboxContract  $inbox
     * @return Option<string>
     */
    private function offlineNoticeOf(InboxContract $inbox): Option
    {
        $subject = InboxSubject::of($inbox->id);

        return $this->chatAgents->agentOf($inbox)
            ->filter(self::isLocalAgent(...))
            ->filterNot(fn (AgentContract $agent): bool => $this->runs->hasActiveRunIn($agent->actorId, $subject))
            ->map(static fn (): string => __('chat.layout_of.offline_notice'));
    }

    /**
     * What another domain has the chat say about the terminal of its agent, such as that it runs older files; none
     * otherwise.
     *
     * @param  InboxContract  $inbox
     * @return Option<string>
     */
    private function terminalNoticeOf(InboxContract $inbox): Option
    {
        $sources = $this->journal->extensions()->implementing(ChatNoticeSource::class);

        foreach ($this->chatAgents->agentOf($inbox)->filter(self::isLocalAgent(...)) as $agent) {
            foreach ($sources->make() as $source) {
                return $source->noticeOf($inbox->id, $agent->actorId);
            }
        }

        return new None();
    }

    /**
     * Whether the agent works on the user's machine.
     */
    private static function isLocalAgent(AgentContract $agent): bool
    {
        return ! $agent->worksInAgentContainer;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->chatRequest->record()->label;
    }
}
