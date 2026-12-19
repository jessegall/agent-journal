<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\PresenceReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Shell\Events\ProcessEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Data\ChatToolbarData;
use Domain\Chat\Data\ProjectLocationData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Http\Layouts\Concerns\HasConversation;
use Domain\Chat\Support\ProjectChoiceReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\Agents;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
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
    private const array LAYOUT_EVENTS = [MessageEvent::class, ChatEvent::class, DriverRunEvent::class];

    #[Hidden, FromContainer(Agents::class)]
    public Agents $agents;

    #[Hidden, FromContainer(DriverRegistry::class)]
    public DriverRegistry $drivers;

    #[Hidden, FromContainer(PresenceReader::class)]
    public PresenceReader $presence;

    #[Hidden, FromContainer(ProjectChoiceReader::class)]
    public ProjectChoiceReader $projectChoices;

    #[Hidden, FromContainer(DriverRunStore::class)]
    public DriverRunStore $runs;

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
            ->toolbar($this->toolbarOf($inbox))
            ->openPanel($this->openPanel())
            ->inputLabel(__('chat.layout_of.input_label'))
            ->outputLabel(__('chat.layout_of.output_label'))
            ->noOutputText(__('chat.layout_of.no_output_text'))
            ->newChatLabel(__('chat.layout_of.new_chat_label'))
            ->newChatHref(route('chats.new'))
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
     * The bar under the chat tabs: the panels it offers, the project the chat's agent works in and the chat's own menu.
     */
    private function toolbarOf(InboxContract $inbox): ChatToolbarData
    {
        $location = $this->agentBars->agent()->flatMap($this->locationOfAgent(...));
        $onToolbar = array_filter($this->childScreens->childrenOf(ChatPanelPageLayout::class), self::isOnToolbar(...));

        $panels = array_map(
            static fn (string $page): ChildScreenTabData => ChildScreenTabData::ofPage($page, ['inbox' => $inbox->id]),
            array_values($onToolbar),
        );

        return ChatToolbarData::from([
            'label' => __('chat.toolbar.label'),
            'panels' => $panels,
            'location' => $location,
            'contextMenu' => RecordMenu::referenceTo(RecordReference::to(Inbox::class, $inbox->id)),
            'menuSubject' => __('chat.toolbar.menu_subject'),
        ]);
    }

    /**
     * Whether the chat's toolbar offers the panel.
     *
     * @param  class-string<ChatPanelPageLayout>  $page
     * @return bool
     */
    private static function isOnToolbar(string $page): bool
    {
        return $page::isOnToolbar();
    }

    /**
     * The project the chat's agent works in now.
     *
     * @param  ChatAgentData  $agent
     * @return Option<ProjectLocationData>
     */
    private function locationOfAgent(ChatAgentData $agent): Option
    {
        return $this->projectChoices->locationOf($agent->actorId);
    }

    /**
     * The panel beside the conversation, headed by the open panel's name, with the child pages of the chat as its tabs
     * only in a chat without an agent; an agent's chat opens them from the page's menu.
     *
     * @param  string  $inboxId
     * @param  list<ChildScreenTabData>  $panels
     * @return PagePanelData
     */
    private function panelOf(string $inboxId, array $panels): PagePanelData
    {
        $open = $this->openPanelPage();
        $tabs = $this->agentBars->agent()->isDefined() ? [] : $panels;

        return PagePanelData::from([
            'key' => 'chat',
            'label' => __('chat.panel_of.label'),
            'tabs' => $tabs,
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
     * The chats the actor is in, as the chat page's tabs: the few it opened last whose tab it did not close, in the order
     * of their tab positions, which only moving a tab changes, with the open chat always among them.
     *
     * @param  Actor  $actor
     * @param  string  $openInboxId
     * @return list<ChatTabData>
     */
    private function tabsOf(Actor $actor, string $openInboxId): array
    {
        $open = $this->inboxes->find($openInboxId, self::withTabFacts(InboxFilters::forActor($actor), $actor));

        $shown = self::withTabFacts(InboxFilters::shownTo($actor), $actor)
            ->except($openInboxId)
            ->limit(self::TAB_LIMIT - 1);

        $inboxes = new Collection([...$open, ...$this->inboxes->findMany($shown)->values()]);

        /**
         * @var list<string> $inboxIds
         */
        $inboxIds = $inboxes->pluck('id')->all();
        $subjects = array_map(InboxSubject::of(...), $inboxIds);
        $workingSubjects = $this->runs->workingSubjectsOf($subjects);
        $memberIds = $inboxes->flatMap->memberActorIds()->unique()->values()->all();
        $agentsByActorId = $this->agents->findMany(AgentFilters::forActors($memberIds))->keyBy('actorId')->all();
        $onlineActorIds = $this->presence->onlineAmong($memberIds);
        $tabs = [];

        foreach ($inboxes->sortBy(self::tabPositionOf(...))->all() as $inbox) {
            $agent = self::agentOf($inbox->memberActorIds(), $agentsByActorId);

            $mark = $agent->map(
                fn (AgentContract $chatAgent): DriverMarkData => $this->drivers->markOf($chatAgent->driver),
            );

            $isWorking = in_array(InboxSubject::of($inbox->id), $workingSubjects, true);
            $isOnline = self::isOnlineAmong($onlineActorIds, $agent);
            $isLocal = $agent->filter(self::isLocalAgent(...))->isDefined();
            $isOpen = $inbox->id === $openInboxId;

            $tabs[] = ChatTabData::ofInbox($inbox, $mark, $isWorking, $isOnline, $isLocal, $isOpen);
        }

        return $tabs;
    }

    /**
     * The filters with what a tab shows of a chat: its members, how much the actor has not read and where its tab stands.
     */
    private static function withTabFacts(InboxFilters $filters, Actor $actor): InboxFilters
    {
        return $filters->withMembers()->withUnreadCount($actor)->withTabPosition($actor);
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

        $newest = AgentFilters::forActors($inbox->memberActorIds())->limit(1);

        return Option::fromValue($this->agents->findMany($newest)->first())
            ->filter(self::isLocalAgent(...))
            ->filterNot(fn (AgentContract $agent): bool => $this->runs->hasActiveRunIn($agent->actorId, $subject))
            ->map(static fn (): string => __('chat.layout_of.offline_notice'));
    }

    /**
     * Whether the chat's agent is among the actors that are online; a chat without an agent is not.
     *
     * @param  Option<AgentContract>  $agent
     * @param  list<string>  $actorIds
     * @return bool
     */
    private static function isOnlineAmong(array $actorIds, Option $agent = new None()): bool
    {
        foreach ($agent as $chatAgent) {
            return in_array($chatAgent->actorId, $actorIds, true);
        }

        return false;
    }

    /**
     * Whether the agent works on the user's machine, as its driver says.
     */
    private static function isLocalAgent(AgentContract $agent): bool
    {
        return ! $agent->driver::worksInAgentContainer();
    }

    /**
     * Where the viewer's tab of the inbox stands; last for an inbox read without its position.
     */
    private static function tabPositionOf(InboxContract $inbox): float
    {
        return $inbox->tabPosition->getOrElse(INF);
    }

    /**
     * The first agent among an inbox's members; none for an inbox without one.
     *
     * @param  list<string>  $inboxMemberIds
     * @param  array<string, AgentContract>  $agentsByActorId
     * @return Option<AgentContract>
     */
    private static function agentOf(array $inboxMemberIds, array $agentsByActorId): Option
    {
        $memberIds = array_flip($inboxMemberIds);
        $memberAgents = array_values(array_intersect_key($agentsByActorId, $memberIds));

        return Option::fromArraysValue($memberAgents, 0);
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
