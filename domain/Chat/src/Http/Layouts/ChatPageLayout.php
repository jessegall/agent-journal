<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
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
use Domain\Chat\Contracts\ChatHeaderSource;
use Domain\Chat\Contracts\MessageExtension;
use Domain\Chat\Contracts\WordsOffer;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatNoticeData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ChatPinData;
use Domain\Chat\Data\ChatMessageSearchData;
use Domain\Chat\Data\ChatSwitcherData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Data\MessageExtensionData;
use Domain\Chat\Data\WordsOfferData;
use Domain\Chat\Dto\ChatNotice;
use Domain\Chat\Events\ChatPinEvent;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\Chat\Http\Menus\ChatCardActions;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Resolvers\ChatPinsDataResolver;
use Domain\Chat\Http\Resolvers\ChatMessageSearchResolver;
use Domain\Chat\Http\Resolvers\ChatSwitcherResolver;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatCardPlaces;
use Domain\Chat\Support\ChatNoticeReader;
use Domain\Chat\Support\ChatTabReader;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageContentEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Routing\Route;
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

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[Hidden, FromContainer(RecordCardRegistry::class)]
    public RecordCardRegistry $recordCards;

    #[Hidden, FromContainer(RecordPanelRegistry::class)]
    public RecordPanelRegistry $recordPanels;

    #[Hidden, FromContainer(ChatAgentReader::class)]
    public ChatAgentReader $chatAgents;

    #[Hidden, FromContainer(ChatTabReader::class)]
    public ChatTabReader $tabs;

    #[Hidden, FromContainer(ChatNoticeReader::class)]
    public ChatNoticeReader $notices;

    #[Hidden, FromContainer(ChatPinsDataResolver::class)]
    public ChatPinsDataResolver $pinsResolver;

    #[Hidden, FromContainer(ChildCardRegistry::class)]
    public ChildCardRegistry $childCards;

    #[Hidden, FromContainer(Journal::class)]
    public Journal $journal;

    #[Hidden, FromContainer(ChatPolicy::class)]
    public ChatPolicy $chatPolicy;

    /**
     * The buttons other domains add beside words in the chat.
     *
     * @var ClosureLazy|list<WordsOfferData>
     */
    #[Computed]
    #[DataCollectionOf(WordsOfferData::class)]
    public ClosureLazy|array $wordsOffers {
        get => DataResolver::lazyReadOf($this->offersOfChat(...));
    }

    /**
     * What other domains add to the messages of the chat, read again when it changes.
     *
     * @var LiveProp|list<MessageExtensionData>
     */
    #[Computed]
    #[DataCollectionOf(MessageExtensionData::class)]
    #[TypeScriptType('list<'.MessageExtensionData::class.'>')]
    public LiveProp|array $messageExtensions {
        get => DataResolver::liveReadInRecord(
            $this->messageExtensionsOfChat(...),
            $this->messageExtensionSignals(),
            RecordReference::to(Inbox::class, $this->chatRequest->recordId()),
        );
    }

    /**
     * The chats the list under the open chat's tab shows, read when the list opens and again for the words typed in it.
     */
    #[DataResolver(ChatSwitcherResolver::class)]
    public OptionalProp|ChatSwitcherData $chatSwitcher;

    /**
     * The messages that hold the words searched for in the chat, read only when the viewer searches.
     */
    #[DataResolver(ChatMessageSearchResolver::class)]
    public OptionalProp|ChatMessageSearchData $messageSearch;

    /**
     * What is pinned at the top of the chat, read again when something is pinned or closed, or what a pin opens changes.
     *
     * @var LiveProp|list<ChatPinData>
     */
    #[Computed]
    #[DataCollectionOf(ChatPinData::class)]
    #[TypeScriptType('list<'.ChatPinData::class.'>')]
    public LiveProp|array $pins {
        get => DataResolver::liveReadWithLateEvents($this->pinsResolver->resolve(...), fn (): array => [
            ...DataResolver::broadcastNamesAt(
                [ChatPinEvent::class, MessageContentEvent::class],
                [$this->chatRequest->place()],
            ),
            ...$this->recordCards->eventsOf($this->pinsResolver->pinnedRecords()),
        ]);
    }

    /**
     * What the page shows around the conversation: its tabs and the composer's texts, read again when a chat comes, goes or
     * gets another name. How many messages a tab counts and how its chat stands come in broadcasts of their own.
     */
    #[Computed]
    public LiveProp|ChatLayoutData $layout {
        get => DataResolver::liveReadWithLateEvents($this->layoutOf(...), $this->layoutEvents(...));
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
        get => DataResolver::liveReadInRecord(
            fn (): array => $this->childCards->badgesOf(ChatCard::class),
            $this->childCards->badgeSignalsOf(ChatCard::class),
            $this->chatRequest->place(),
        );
    }

    /**
     * The buttons other domains add to the header, each leading to a page about the chat.
     *
     * @var ClosureLazy|list<PageActionData>
     */
    #[Computed]
    #[DataCollectionOf(PageActionData::class)]
    #[TypeScriptType('list<'.PageActionData::class.'>')]
    public ClosureLazy|array $headerActions {
        get => DataResolver::lazyReadOf($this->headerActionsOfChat(...));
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
     * The tabs of the viewer's chats, read once for the request.
     *
     * @var list<ChatTabData>
     */
    private array $chatTabs;

    /**
     * The floating cards of the chat, made once for the request.
     *
     * @var list<ChildCardData>
     */
    private array $chatCards;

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
     * Builds what the page shows around the conversation.
     */
    private function layoutOf(): ChatLayoutData
    {
        $inbox = $this->chatRequest->record();
        $listHref = route('chats.index');

        return ChatLayoutData::builder()
            ->title($inbox->label)
            ->tabs($this->chatTabs())
            ->currentKey($inbox->id)
            ->tabsLabel(__('chat.layout.tabs_label'))
            ->listHref($listHref)
            ->contextMenu(MenuReferenceData::to(ChatMenu::class, $inbox->id))
            ->menuSubject(__('chat.toolbar.menu_subject'))
            ->inputLabel(__('chat.layout.input_label'))
            ->outputLabel(__('chat.layout.output_label'))
            ->noOutputText(__('chat.layout.no_output_text'))
            ->notice($this->noticeOf($inbox))
            ->recordAddresses($this->recordPanels->addressesIn($inbox->id, $this->panels()))
            ->build();
    }

    /**
     * Changes to which tabs there are, and to the notice of the open chat.
     *
     * @return list<string>
     */
    private function layoutEvents(): array
    {
        return $this->tabs->reloadEventsOf($this->current->actor(), $this->chatTabs());
    }

    /**
     * The tabs of the viewer's chats, with the open one among them.
     *
     * @return list<ChatTabData>
     */
    private function chatTabs(): array
    {
        return $this->chatTabs ??= $this->tabs->tabsOf($this->current->actor(), $this->chatRequest->record());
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
        return $this->chatCards ??= $this->placedCards();
    }

    /**
     * Makes the floating cards of the chat, each where the viewer put it.
     *
     * @return list<ChildCardData>
     */
    private function placedCards(): array
    {
        $parameters = ['inbox' => $this->chatRequest->recordId()];

        $cards = $this->childCards->cardsOf(ChatCard::class, $parameters, $this->chatRequest->cardKey());

        return ChatCardPlaces::placeAll($cards, $this->current->actor());
    }

    /**
     * What each other domain offers beside words in the chat; nothing while the viewer may only read it.
     *
     * @return list<WordsOfferData>
     */
    private function offersOfChat(): array
    {
        if (! $this->chatPolicy->write($this->chatRequest->recordId())) {
            return [];
        }

        $offers = [];

        foreach ($this->journal->extensions()->implementing(WordsOffer::class)->make() as $source) {
            array_push($offers, ...$source->offerIn($this->chatRequest->record()));
        }

        return $offers;
    }

    /**
     * The button of each other domain that has a page about the chat.
     *
     * @return list<PageActionData>
     */
    private function headerActionsOfChat(): array
    {
        $actions = [];

        foreach ($this->journal->extensions()->implementing(ChatHeaderSource::class)->make() as $source) {
            array_push($actions, ...$source->actionIn($this->chatRequest->record()));
        }

        return $actions;
    }

    /**
     * What each other domain adds to the messages of the chat.
     *
     * @return list<MessageExtensionData>
     */
    private function messageExtensionsOfChat(): array
    {
        $extensions = [];

        foreach ($this->journal->extensions()->implementing(MessageExtension::class)->make() as $source) {
            array_push($extensions, ...$source->extensionIn($this->chatRequest->recordId()));
        }

        return $extensions;
    }

    /**
     * The event groups that change one of those extensions.
     *
     * @return list<class-string>
     */
    private function messageExtensionSignals(): array
    {
        $signals = [];

        foreach ($this->journal->extensions()->implementing(MessageExtension::class)->make() as $source) {
            array_push($signals, ...$source->reloadSignals());
        }

        return $signals;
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
            __('chat.panels.label'),
            ['inbox' => $inboxId],
            'chats.show',
            $this->openPanelPage(),
            $this->openAddressValues(),
        );

        return $panel->withCards(array_values($cards));
    }

    /**
     * What stands in the address of the page that is open, by name, such as the chat and the record; empty without a route.
     *
     * @return array<string, string>
     */
    private function openAddressValues(): array
    {
        return Option::fromValue($this->chatRequest->route())
            ->map(static fn (Route $route): array => array_intersect_key(
                $route->originalParameters(),
                array_flip($route->parameterNames()),
            ))
            ->getOrElse([]);
    }

    /**
     * What another domain has the chat say about its agent on the user's machine, such as that its terminal is closed;
     * none otherwise.
     *
     * @param  InboxContract  $inbox
     * @return Option<ChatNoticeData>
     */
    private function noticeOf(InboxContract $inbox): Option
    {
        return $this->chatAgents->agentOf($inbox)
            ->filter(self::isLocalAgent(...))
            ->flatMap(fn (AgentContract $agent): Option => $this->notices->noticeOf($inbox->id, $agent->actorId))
            ->map($this->noticeForViewer(?, $inbox->id))
            ->map(ChatNoticeData::fromChatNotice(...));
    }

    /**
     * The notice as the viewer gets it: without a choice to make for one who may not write in the chat.
     *
     * @param  ChatNotice  $notice
     * @param  string  $chatId
     * @return ChatNotice
     */
    private function noticeForViewer(ChatNotice $notice, string $chatId): ChatNotice
    {
        if ($notice->choice->isEmpty() || $this->chatPolicy->write($chatId)) {
            return $notice;
        }

        return $notice->withoutChoice();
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
