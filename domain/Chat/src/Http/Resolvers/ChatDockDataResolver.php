<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\RecordCards\RecordCardRegistry;
use Domain\Chat\Data\ChatDockData;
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
    public function __construct(
        private ChatRequest $request,
        private DockItemCardReader $itemCards,
        private RecordCardRegistry $recordCards,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatDockData
    {
        $openItems = DockItem::query()
            ->openIn($this->request->recordId())
            ->forCardedTypes($this->recordCards->cardedTypes())
            ->inShownOrder()
            ->get()
            ->values()
            ->all();

        $items = array_slice($openItems, -DockItem::MAX_OPEN);
        $shownItems = $this->itemCards->itemsOf($items);

        return ChatDockData::from([
            'chatKey' => $this->request->recordId(),
            'items' => $shownItems,
            'label' => __('chat.dock.label'),
            'foldLabel' => __('chat.dock.fold_label'),
            'unfoldLabel' => __('chat.dock.unfold_label'),
            'openLabel' => __('chat.dock.open_label'),
        ]);
    }
}
