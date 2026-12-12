<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverRegistry;
use App\Http\Attributes\DataResolver;
use App\Http\Enums\Icon;
use App\Http\Pages\PageObject;
use Domain\Chat\Data\ChatLayoutData;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\LiveProp;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The page object every chat page extends: the tabs of the viewer's chats, the conversation of one and the panels that
 * open beside it.
 */
abstract class ChatPageLayout extends PageObject
{
    /**
     * The most chats the tab bar shows.
     */
    private const int TAB_LIMIT = 12;

    #[Hidden, FromContainer(InboxesStore::class)]
    public InboxesStore $inboxes;

    #[Hidden, FromContainer(AgentsStore::class)]
    public AgentsStore $agents;

    #[Hidden, FromContainer(DriverRegistry::class)]
    public DriverRegistry $drivers;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(ChatRequest::class)]
    public ChatRequest $chatRequest;

    /**
     * What the page shows around the conversation: its tabs, the composer's texts and the panels, reloaded when a
     * message in any of the viewer's chats is written or read, so the tabs' unread counts follow.
     */
    #[Computed]
    public LiveProp|ChatLayoutData $layout {
        get => DataResolver::liveReadOf($this->layoutOf(...), [MessageEvent::class, ChatEvent::class]);
    }

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'chat/Chat';
    }

    /**
     * The panels that open beside the conversation, each naming the page's prop it shows.
     *
     * @return list<ChatPanelData>
     */
    protected function panels(): array
    {
        return [
            new ChatPanelData(
                'activity',
                'Activity',
                Icon::Activity,
                'No tools used yet',
                'Each tool the agent uses shows here as it works, with what it was given and what it gave back.',
            ),
            new ChatPanelData(
                'subagents',
                'Subagents',
                Icon::Agents,
                'No subagents started yet',
                'A subagent the agent starts for a side job shows here with its brief and its answer.',
            ),
            new ChatPanelData(
                'terminal',
                'Terminal',
                Icon::Terminal,
                'No commands run yet',
                'Each command the agent runs in its shell shows here with what it printed.',
            ),
            new ChatPanelData(
                'edits',
                'File edits',
                Icon::File,
                'No files changed yet',
                'Each file the agent changes shows here with the lines it added and removed.',
            ),
        ];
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

        return ChatLayoutData::from([
            'title' => $inbox->label,
            'tabs' => $tabs,
            'currentKey' => $inbox->id,
            'tabsLabel' => 'Open chats',
            'listLabel' => 'All chats',
            'listHref' => $listHref,
            'firstUnreadKey' => $firstUnreadKey,
            'emptyText' => 'No messages yet. Write the first one below.',
            'composerPlaceholder' => 'Write a message',
            'sendLabel' => 'Send',
            'panels' => $this->panels(),
            'closePanelLabel' => 'Close the panel',
            'inspectorLabel' => 'Inspector',
            'inputLabel' => 'Input',
            'outputLabel' => 'Output',
            'noOutputText' => 'No output yet.',
            'markWhenLabel' => 'When',
            'markSegmentsLabel' => 'Each part and how long it ran',
            'reactions' => array_column(Reaction::cases(), 'value'),
            'widthLabel' => 'Width of the chat',
            'newChatLabel' => 'New chat',
            'newChatHref' => route('chats.new'),
        ]);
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
        $newestMarks = ChatMark::query()->newestPerInbox($inboxIds)->get()->keyBy('inbox_id')->all();
        /**
         * @var list<string> $memberIds
         */
        $memberIds = $inboxes->flatMap->memberActorIds()->unique()->values()->all();
        $agentsByActorId = $this->agents->forActorIds($memberIds)->keyBy('actor_id')->all();
        $tabs = [];

        foreach (array_reverse($inboxes->all()) as $inbox) {
            $agent = self::agentOf($inbox, $agentsByActorId);
            $mark = $agent->map(fn (Agent $chatAgent): DriverMarkData => $this->drivers->markOf($chatAgent->driver));
            $newestMark = Option::fromArraysValue($newestMarks, $inbox->id);
            $isWorking = $newestMark->map(static fn (ChatMark $last): bool => $last->type->isWorking())->getOrElse(false);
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
