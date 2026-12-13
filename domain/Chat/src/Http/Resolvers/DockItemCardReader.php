<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;
use App\Http\RecordCards\RecordCardReader;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;

/**
 * Reads the cards of docked items, each record's card read with the others of its type; an item without a card is left
 * out.
 */
final readonly class DockItemCardReader
{
    public function __construct(private RecordCardReader $cards) {}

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

        return self::shownItemsOf($items, $cards);
    }

    /**
     * The docked items whose record shows a card, in their order.
     *
     * @param  array<int, DockItem>  $items
     * @param  array<string, RecordCardData>  $cards
     * @return list<DockItemData>
     */
    private static function shownItemsOf(array $items, array $cards): array
    {
        $shown = [];

        foreach ($items as $item) {
            $card = $cards[$item->record] ?? null;

            if ($card !== null) {
                $shown[] = DockItemData::ofItem($item, $card);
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
