<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;
use App\Http\RecordCards\RecordCardReader;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordPanelRegistry;

/**
 * Reads the cards of docked items, each record's card read with the others of its type; an item without a card is left
 * out.
 */
final readonly class DockItemCardReader
{
    public function __construct(private RecordCardReader $cards, private RecordPanelRegistry $panels) {}

    /**
     * The items whose record shows a card, in their order, each with its card and actions.
     *
     * @param  array<int, DockItem>  $items
     * @return list<DockItemData>
     */
    public function itemsOf(array $items): array
    {
        $listedItems = array_values($items);
        $references = array_map(self::referenceOf(...), $listedItems);
        $cards = $this->cards->cardsOf($references);

        return $this->shownItemsOf($items, $cards);
    }

    /**
     * The docked items whose record shows a card, in their order: each card's menu is the dock card's, which holds the
     * record's, and the card opens in the chat's panel where its domain gives the record a tab there.
     *
     * @param  array<int, DockItem>  $items
     * @param  array<string, RecordCardData>  $cards
     * @return list<DockItemData>
     */
    private function shownItemsOf(array $items, array $cards): array
    {
        $shown = [];

        foreach ($items as $item) {
            $card = $cards[$item->record] ?? null;

            if ($card !== null) {
                $framedCard = $card->withoutContextMenu();
                $panelCard = $this->panels->addressOf($item)->map($framedCard->withHref(...))->getOrElse($framedCard);

                $shown[] = DockItemData::ofItem($item, $panelCard);
            }
        }

        return $shown;
    }

    /**
     * The record the item docks.
     */
    private static function referenceOf(DockItem $item): RecordReference
    {
        return RecordReference::fromText($item->record);
    }
}
