<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Data\ChatAgentMarkData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Events\ChatPreferenceEvent;
use Domain\Chat\Events\DockItemEvent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Collection;

/**
 * Reads the chats an actor has open, as the tabs at the top of a chat and of a new one.
 */
final readonly class ChatTabReader
{
    /**
     * The event groups that change a tab as they happen in its chat.
     */
    private const array TAB_EVENTS = [
        InboxEvent::class,
        DockItemEvent::class,
        DriverRunStateEvent::class,
        ChatPreferenceEvent::class,
    ];

    public function __construct(
        private InboxesApi $inboxes,
        private BrowserChats $browser,
        private ChatAgentMarkReader $agentMarks,
        private WaitingChatReader $waiting,
        private ChatNoticeReader $notices,
    ) {}

    /**
     * The tabs beside the one of a chat that is not started yet, which stands last.
     *
     * @param  Actor  $actor
     * @return list<ChatTabData>
     */
    public function tabsWithNewChat(Actor $actor): array
    {
        $inboxes = $this->browser->openOf($actor, self::withTabFacts(?, $actor));

        return [...$this->tabsFrom($actor, $inboxes), ChatTabData::ofNewChat()];
    }

    /**
     * The chats the actor has open in this browser, as the chat page's tabs: every one whose tab it did not close, in the
     * order of their tab positions, which only moving a tab changes, with the open chat always among them.
     *
     * @param  Actor  $actor
     * @param  string  $openInboxId
     * @return list<ChatTabData>
     */
    public function tabsOf(Actor $actor, string $openInboxId): array
    {
        $open = $this->inboxes->findMany(InboxFilters::forActor($actor)->withMembers()->only($openInboxId))->values();

        $others = $this->browser->openOf($actor, self::withTabFacts(?, $actor))
            ->reject(static fn (InboxContract $chat): bool => $chat->id === $openInboxId);

        $inboxes = new Collection([...$open, ...$others]);

        return $this->tabsFrom($actor, $inboxes, new Some($openInboxId));
    }

    /**
     * The broadcasts after which the tabs are read again: something in the chat of a tab changes how it looks, or the actor
     * gets, opens or closes a chat. The open chat counts no unread messages, so its messages change no tab.
     *
     * @param  Actor  $actor
     * @param  list<ChatTabData>  $tabs
     * @param  Option<string>  $openInboxId  the chat that is open; none on the page of a new chat
     * @return list<string>
     */
    public function reloadEventsOf(Actor $actor, array $tabs, Option $openInboxId = new None()): array
    {
        $chats = [];
        $agents = [];

        foreach ($tabs as $tab) {
            if ($tab->key !== ChatTabData::NEW_CHAT) {
                $chats[$tab->key] = RecordReference::to(Inbox::class, $tab->key);
            }

            foreach ($tab->agent->filter(self::followsPresence(...)) as $agent) {
                $agents[$agent->actorId] = RecordReference::toActor($agent->actorId);
            }
        }

        $countedChats = array_diff_key($chats, array_flip([...$openInboxId]));

        return [
            ...DataResolver::broadcastNamesAt(self::TAB_EVENTS, array_values($chats)),
            ...DataResolver::broadcastNamesAt([PresenceEvent::class], array_values($agents)),
            ...DataResolver::broadcastNamesAt([MessageCountEvent::class], array_values($countedChats)),
            ...$this->notices->reloadEventsOf(array_keys($chats)),
            DataResolver::broadcastNameAt(InboxEvent::class, RecordReference::toActor($actor->actorId())),
        ];
    }

    /**
     * The tabs in display order, with the most recently opened chat ranked first.
     *
     * @param  Actor  $actor
     * @param  Collection<int, InboxContract>  $inboxes
     * @param  Option<string>  $openInboxId  the chat that is open; none on the page of a new chat
     * @return list<ChatTabData>
     */
    private function tabsFrom(Actor $actor, Collection $inboxes, Option $openInboxId = new None()): array
    {
        $inboxIds = $inboxes->map(static fn (InboxContract $inbox): string => $inbox->id)->values()->all();
        $ranks = array_flip($inboxIds);
        $waitingInboxIds = $this->waiting->idsAmong($inboxIds);
        $agentMarks = $this->agentMarks->marksOf($inboxes);
        $preferences = ChatPreferences::ofChats($actor, $inboxIds);
        $tabs = [];

        foreach ($inboxes as $inbox) {
            $agent = Option::fromArraysValue($agentMarks, $inbox->id);
            $isWaiting = in_array($inbox->id, $waitingInboxIds, true);
            $isOpen = $openInboxId->isSameAs(new Some($inbox->id));

            $preference = Option::fromArraysValue($preferences, $inbox->id);
            $isPinned = false;
            $openedRank = $ranks[$inbox->id];
            $position = ChatPreferences::defaultPositionOf($inbox, $actor);

            foreach ($preference as $stored) {
                $isPinned = $stored->isPinned();
                $position = $position->map($stored->position(...));
            }

            $tabs[] = ChatTabData::ofInbox($inbox, $agent, $isOpen, $isWaiting, $isPinned, $openedRank, $position);
        }

        usort($tabs, self::compareTabs(...));

        return $tabs;
    }

    /**
     * Whether the tab shows the agent as offline once it gives no sign of life; one with a terminal goes by that.
     */
    private static function followsPresence(ChatAgentMarkData $agent): bool
    {
        return $agent->followsPresence;
    }

    /**
     * The filters for the members and unread count shown in a tab.
     */
    private static function withTabFacts(InboxFilters $filters, Actor $actor): InboxFilters
    {
        return $filters->withMembers()->withUnreadCount($actor);
    }

    /**
     * Orders pinned tabs first and keeps each group in its saved order.
     */
    private static function compareTabs(ChatTabData $one, ChatTabData $other): int
    {
        $onePosition = $one->position->getOrElse(INF);
        $otherPosition = $other->position->getOrElse(INF);

        return [$other->isPinned, $onePosition] <=> [$one->isPinned, $otherPosition];
    }
}
