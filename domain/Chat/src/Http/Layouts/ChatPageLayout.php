<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Shell\Events\ProcessEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use Domain\Chat\Data\ChatChoicesData;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Chat\Http\Resolvers\ChatChoicesResolver;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\ChatAgentMarkReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;

/**
 * The page object every chat page extends: the tabs of the viewer's chats, the conversation of one and the panels that
 * open beside it, each a child page at an address of its own.
 */
abstract class ChatPageLayout extends PageObject implements Screen
{
    use HasConversation;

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
    private const array LAYOUT_EVENTS = [MessageEvent::class, ChatEvent::class, DriverRunEvent::class];

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(ChatAgentMarkReader::class)]
    public ChatAgentMarkReader $agentMarks;

    #[Hidden, FromContainer(DriverRunStore::class)]
    public DriverRunStore $runs;

    /**
     * The chats the list under the open chat's tab shows, read when the list opens and again for the words typed in it.
     */
    #[DataResolver(ChatChoicesResolver::class)]
    public OptionalProp|ChatChoicesData $chatChoices;

    /**
     * What the page shows around the conversation: its tabs, the composer's texts and the panels, reloaded when a
     * message in any of the viewer's chats is written or read, so the tabs' unread counts follow.
     */
    #[Computed]
    public LiveProp|ChatLayoutData $layout {
        get => DataResolver::liveReadOf($this->layoutOf(...), self::LAYOUT_EVENTS);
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
     * Builds what the page shows around the conversation.
     */
    private function layoutOf(): ChatLayoutData
    {
        $inbox = $this->chatRequest->record();
        $viewer = $this->current->actor();
        $tabs = $this->tabsOf($viewer, $inbox->id);
        $listHref = route('chats.index');
        $panels = $this->panels();

        return ChatLayoutData::builder()
            ->title($inbox->label)
            ->tabs($tabs)
            ->currentKey($inbox->id)
            ->tabsLabel(__('chat.layout_of.tabs_label'))
            ->listHref($listHref)
            ->panel($this->panelOf($inbox->id, $panels))
            ->contextMenu(MenuReferenceData::to(ChatMenu::class, $inbox->id))
            ->menuSubject(__('chat.toolbar.menu_subject'))
            ->openPanel($this->openPanel())
            ->inputLabel(__('chat.layout_of.input_label'))
            ->outputLabel(__('chat.layout_of.output_label'))
            ->noOutputText(__('chat.layout_of.no_output_text'))
            ->offlineNotice($this->offlineNoticeOf($inbox))
            ->build();
    }

    /**
     * What the open panel keeps its choices under and shows while it is empty; none while no panel is open.
     *
     * @return Option<ChatPanelData>
     */
    private function openPanel(): Option
    {
        foreach ($this->openPanelPage() as $page) {
            return Some::create(ChatPanelData::ofPage($page));
        }

        return None::create();
    }

    /**
     * The page's own menu with the chat's panels, so they open beside the chat from a right click.
     */
    #[Override]
    public function menuGroups(): array
    {
        $panels = array_map(self::panelActionOf(...), $this->panels());

        return [...parent::menuGroups(), MenuGroupData::ofActions('panels', $panels)];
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
     * The panel beside the conversation, with the child pages of the chat as its tabs, the open one named.
     *
     * @param  string  $inboxId
     * @param  list<ChildScreenTabData>  $panels
     * @return PagePanelData
     */
    private function panelOf(string $inboxId, array $panels): PagePanelData
    {
        $open = $this->openPanelPage();

        return PagePanelData::from([
            'key' => 'chat',
            'label' => __('chat.panel_of.label'),
            'tabs' => $panels,
            'openKey' => $open->map(static fn (string $page): string => $page::key())->getOrCall(Optional::create(...)),
            'component' => $open->map(
                static fn (string $page) => $page::panelComponent(),
            )->getOrCall(Optional::create(...)),
            'closeHref' => route('chats.show', ['inbox' => $inboxId]),
            'heading' => $open->map(
                static fn (string $page): string => $page::label(),
            )->getOrCall(Optional::create(...)),
        ]);
    }

    /**
     * The chats the actor has open, as the chat page's tabs: every one whose tab it did not close, in the order of their
     * tab positions, which only moving a tab changes, with the open chat always among them.
     *
     * @param  Actor  $actor
     * @param  string  $openInboxId
     * @return list<ChatTabData>
     */
    private function tabsOf(Actor $actor, string $openInboxId): array
    {
        $open = $this->inboxes->find($openInboxId, self::withTabFacts(InboxFilters::forActor($actor), $actor));
        $shown = self::withTabFacts(InboxFilters::shownTo($actor), $actor)->except($openInboxId);

        $inboxes = new Collection([...$open, ...$this->inboxes->findMany($shown)->values()]);
        $inboxIds = $inboxes->map(static fn (InboxContract $inbox): string => $inbox->id)->values()->all();
        $ranks = array_flip($inboxIds);
        $waitingInboxIds = DockItem::query()->waitingInAny($inboxIds)->pluck('inbox_id')->all();
        $agentMarks = $this->agentMarks->marksOf($inboxes);
        $tabs = [];

        foreach ($inboxes->sort(self::compareTabs(...))->all() as $inbox) {
            $agent = Option::fromArraysValue($agentMarks, $inbox->id);
            $isWaiting = in_array($inbox->id, $waitingInboxIds, true);

            $isOpen = $inbox->id === $openInboxId;

            $tabs[] = ChatTabData::ofInbox($inbox, $agent, $isOpen, $isWaiting, $ranks[$inbox->id]);
        }

        return $tabs;
    }

    /**
     * The filters with what a tab shows of a chat: its members, how much the actor has not read and where its tab stands.
     */
    private static function withTabFacts(InboxFilters $filters, Actor $actor): InboxFilters
    {
        return $filters->withMembers()->withUnreadCount($actor)->withTabPosition($actor)->withPinned($actor);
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

        $filters = AgentFilters::forActors($inbox->memberActorIds())->limit(1);

        return Option::fromValue($this->agents->findMany($filters)->first())
            ->filter(self::isLocalAgent(...))
            ->filterNot(fn (AgentContract $agent): bool => $this->runs->hasActiveRunIn($agent->actorId, $subject))
            ->map(static fn (): string => __('chat.layout_of.offline_notice'));
    }

    /**
     * Whether the agent works on the user's machine, as its driver says.
     */
    private static function isLocalAgent(AgentContract $agent): bool
    {
        return ! $agent->driver::worksInAgentContainer();
    }

    /**
     * Orders two tabs: the pinned tabs first, each group by the tab position.
     */
    private static function compareTabs(InboxContract $one, InboxContract $other): int
    {
        return [$other->isPinned(), self::tabPositionOf($one)] <=> [$one->isPinned(), self::tabPositionOf($other)];
    }

    /**
     * Where the viewer's tab of the inbox stands; last for an inbox the viewer is no member of.
     */
    private static function tabPositionOf(InboxContract $inbox): float
    {
        return $inbox->tabPosition()->getOrElse(INF);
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
