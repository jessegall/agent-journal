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

        return [...$this->tabsFrom($inboxes), ChatTabData::ofNewChat()];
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

        return $this->tabsFrom($inboxes, new Some($openInboxId));
    }

    /**
     * The tabs of the chats, which come with the one opened last first.
     *
     * @param  Collection<int, InboxContract>  $inboxes
     * @param  Option<string>  $openInboxId  the chat that is open; none on the page of a new chat
     * @return list<ChatTabData>
     */
    private function tabsFrom(Collection $inboxes, Option $openInboxId = new None()): array
    {
        $inboxIds = $inboxes->map(static fn (InboxContract $inbox): string => $inbox->id)->values()->all();
        $ranks = array_flip($inboxIds);
        $waitingInboxIds = DockItem::query()->waitingInAny($inboxIds)->pluck('inbox_id')->all();
        $agentMarks = $this->agentMarks->marksOf($inboxes);
        $tabs = [];

        foreach ($inboxes->sort(self::compareTabs(...))->all() as $inbox) {
            $agent = Option::fromArraysValue($agentMarks, $inbox->id);
            $isWaiting = in_array($inbox->id, $waitingInboxIds, true);
            $isOpen = $openInboxId->isSameAs(new Some($inbox->id));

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
}
