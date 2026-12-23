<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;

/**
 * Reads the chats an actor has open, as the tabs at the top of a chat and of a new one.
 */
final readonly class ChatTabReader
{
    public function __construct(private InboxesApi $inboxes, private ChatAgentMarkReader $agentMarks) {}

    /**
     * The tabs beside the one of a chat that is not started yet, which stands last.
     *
     * @param  Actor  $actor
     * @return list<ChatTabData>
     */
    public function tabsWithNewChat(Actor $actor): array
    {
        $inboxes = $this->inboxes->findMany(self::withTabFacts(InboxFilters::shownTo($actor), $actor))->values();

        return [...$this->tabsFrom($actor, $inboxes), ChatTabData::ofNewChat()];
    }

    /**
     * The chats the actor has open, as the chat page's tabs: every one whose tab it did not close, in the order of their
     * tab positions, which only moving a tab changes, with the open chat always among them.
     *
     * @param  Actor  $actor
     * @param  string  $openInboxId
     * @return list<ChatTabData>
     */
    public function tabsOf(Actor $actor, string $openInboxId): array
    {
        $open = $this->inboxes->findMany(
            self::withTabFacts(InboxFilters::forActor($actor)->only($openInboxId), $actor),
        )->values();

        $shown = self::withTabFacts(InboxFilters::shownTo($actor), $actor)->except($openInboxId);

        $inboxes = new Collection([...$open, ...$this->inboxes->findMany($shown)->values()]);

        return $this->tabsFrom($actor, $inboxes, new Some($openInboxId));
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
        $waitingInboxIds = DockItem::query()->waitingInAny($inboxIds)->pluck('inbox_id')->all();
        $agentMarks = $this->agentMarks->marksOf($inboxes);
        $preferences = ChatPreferences::ofChats($actor, $inboxIds);
        $tabs = [];

        foreach ($inboxes as $inbox) {
            $agent = Option::fromArraysValue($agentMarks, $inbox->id);
            $isWaiting = in_array($inbox->id, $waitingInboxIds, true);
            $isOpen = $openInboxId->isSameAs(new Some($inbox->id));

            $preference = $preferences->get($inbox->id);
            $isPinned = $preference?->isPinned() ?? false;
            $openedRank = $ranks[$inbox->id];

            $position = ChatPreferences::defaultPositionOf($inbox, $actor)
                ->map(static fn (float $default): float => $preference?->position($default) ?? $default);

            $tabs[] = ChatTabData::ofInbox($inbox, $agent, $isOpen, $isWaiting, $isPinned, $openedRank, $position);
        }

        usort($tabs, self::compareTabs(...));

        return $tabs;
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
