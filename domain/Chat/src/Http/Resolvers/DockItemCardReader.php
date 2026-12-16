<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;
use App\Http\RecordCards\RecordCardReader;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Reads the cards of docked items, each record's card read with the others of its type; an item without a card is left
 * out.
 */
final readonly class DockItemCardReader
{
    public function __construct(
        private RecordCardReader $cards,
        private RecordPanelRegistry $panels,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * The items in a chat the viewer is a member of whose record shows a card, in their order, each with its card, its
     * chat and its actions.
     *
     * @param  array<int, DockItem>  $items
     * @return list<DockItemData>
     */
    public function itemsOf(array $items): array
    {
        $inboxIds = array_values(array_unique(array_map(self::inboxIdOf(...), $items)));
        $chats = $this->inboxes->memberInboxesById($this->current->actor(), $inboxIds);
        $memberItems = self::itemsIn($items, $chats);
        $references = array_map(self::referenceOf(...), $memberItems);
        $cards = $this->cards->cardsOf($references);

        return $this->shownItemsOf($memberItems, $chats, $cards);
    }

    /**
     * The docked items whose record shows a card, in their order: each card's menu is the dock card's, which holds the
     * record's, and the card opens in the chat's panel where its domain gives the record a tab there.
     *
     * @param  list<DockItem>  $items
     * @param  array<string, Inbox>  $chats
     * @param  array<string, RecordCardData>  $cards
     * @return list<DockItemData>
     */
    private function shownItemsOf(array $items, array $chats, array $cards): array
    {
        $shown = [];

        foreach ($items as $item) {
            $card = $cards[$item->record] ?? null;

            if ($card !== null) {
                $framedCard = $card->withoutContextMenu();
                $panelCard = $this->panels->addressOf($item)->map($framedCard->withHref(...))->getOrElse($framedCard);

                $shown[] = DockItemData::ofItem($item, $chats[$item->inbox_id], $panelCard);
            }
        }

        return $shown;
    }

    /**
     * The items docked in one of the chats.
     *
     * @param  array<int, DockItem>  $items
     * @param  array<string, Inbox>  $chats
     * @return list<DockItem>
     */
    private static function itemsIn(array $items, array $chats): array
    {
        $kept = [];

        foreach ($items as $item) {
            if (array_key_exists($item->inbox_id, $chats)) {
                $kept[] = $item;
            }
        }

        return $kept;
    }

    /**
     * The id of the chat the item is docked in.
     */
    private static function inboxIdOf(DockItem $item): string
    {
        return $item->inbox_id;
    }

    /**
     * The record the item docks.
     */
    private static function referenceOf(DockItem $item): RecordReference
    {
        return RecordReference::fromText($item->record);
    }
}
