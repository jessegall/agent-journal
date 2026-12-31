<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Data\ChatAgentMarkData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Data\ChatTabStandingData;
use Domain\Chat\Enums\ChatTabStatus;
use Domain\Chat\Events\ChatPreferenceEvent;
use Domain\Chat\Events\DockWaitEvent;
use Domain\Core\Agents\Events\AgentDeletionEvent;
use Domain\Core\Inboxes\Contracts\InboxContract;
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
     * The event groups after which the tabs are read again. How many messages a tab counts and what its agent does come in
     * broadcasts of their own.
     */
    private const array TAB_EVENTS = [InboxEvent::class, DockWaitEvent::class, ChatPreferenceEvent::class];

    public function __construct(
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
     * @param  InboxContract  $open  read with its members
     * @return list<ChatTabData>
     */
    public function tabsOf(Actor $actor, InboxContract $open): array
    {
        $others = $this->browser->openOf($actor, self::withTabFacts(?, $actor))->whereNotIn('id', [$open->id]);

        $isMember = in_array($actor->actorId(), $open->memberActorIds(), true);
        $listed = [...$others];

        if ($isMember && $open->isListed()) {
            array_unshift($listed, $open);
        }

        $inboxes = new Collection($listed);

        return $this->tabsFrom($actor, $inboxes, new Some($open->id));
    }

    /**
     * How the chat stands when its member ids have already been read.
     *
     * @param  string  $inboxId
     * @param  list<string>  $actorIds
     * @return ChatTabStandingData
     */
    public function standingOf(string $inboxId, array $actorIds): ChatTabStandingData
    {
        $isWaiting = $this->waiting->idsAmong([$inboxId => $actorIds]) !== [];
        $agents = $this->agentMarks->marksFor(new Collection([$inboxId => $actorIds]));
        $agent = Option::fromArraysValue($agents, $inboxId);

        return new ChatTabStandingData($isWaiting, ChatTabStatus::ofChat($isWaiting, $agent), $agent);
    }

    /**
     * The broadcasts after which the tabs are read again: a chat of the actor is renamed, moved or waits for them, its agent
     * comes online, an agent is deleted, or the actor gets, opens or closes a chat.
     *
     * @param  Actor  $actor
     * @param  list<ChatTabData>  $tabs
     * @return list<string>
     */
    public function reloadEventsOf(Actor $actor, array $tabs): array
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

        return [
            ...DataResolver::broadcastNamesAt(self::TAB_EVENTS, array_values($chats)),
            ...DataResolver::broadcastNamesAt([PresenceEvent::class], array_values($agents)),
            ...$this->notices->reloadEventsOf(array_keys($chats)),
            // Not by its actor: once an agent is deleted its tab shows none, so these names are worked out without it.
            DataResolver::broadcastNameOf(AgentDeletionEvent::class),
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

        $members = $inboxes->mapWithKeys(
            static fn (InboxContract $inbox): array => [$inbox->id => $inbox->memberActorIds()],
        );

        $waitingInboxIds = $this->waiting->idsAmong($members->all());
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
