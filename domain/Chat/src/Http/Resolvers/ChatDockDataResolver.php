<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\RecordCards\RecordCardReader;
use App\Http\RecordCards\RecordCardRegistry;
use Domain\Chat\Data\ChatDockData;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Override;

/**
 * Reads the cards docked in the chat the address names, each record's card read with the others of its type.
 *
 * @implements PageResolver<ChatDockData>
 */
final readonly class ChatDockDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private RecordCardReader $cards, private RecordCardRegistry $recordCards) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatDockData
    {
        $openItems = DockItem::query()->openIn($this->request->recordId())->ofCardedTypes($this->recordCards->cardedTypes())->inShownOrder()->get()->values()->all();
        $items = array_slice($openItems, -DockItem::MAX_OPEN);
        $references = array_map(self::referenceOf(...), $items);
        $cards = $this->cards->cardsOf($references);

        $shownItems = self::shownItemsOf($items, $cards);

        return ChatDockData::from([
            'items' => $shownItems,
            'label' => __('chat.dock.label'),
            'foldLabel' => __('chat.dock.fold_label'),
            'unfoldLabel' => __('chat.dock.unfold_label'),
            'openLabel' => __('chat.dock.open_label'),
        ]);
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
