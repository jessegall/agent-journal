<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Commands\UndockChatItems\UndockChatItemsCommand;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatDockData;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordCardRegistry;
use Illuminate\Support\Arr;
use Override;

/**
 * Reads the cards docked in the chat, each record's card read with the others of its type.
 *
 * @implements PageResolver<ChatDockData>
 */
final readonly class ChatDockDataResolver implements PageResolver
{
    public function __construct(
        private ConversationChat $chat,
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
            ->openIn($this->chat->recordId())
            ->forCardedTypes($this->recordCards->cardedTypes())
            ->inShownOrder()
            ->get()
            ->values()
            ->all();

        $itemsWithCard = $this->itemCards->itemsOf($openItems);
        $shownItems = array_slice($itemsWithCard, -DockItem::OPEN_CARD_LIMIT);

        return ChatDockData::from([
            'chatKey' => $this->chat->recordId(),
            'items' => $shownItems,
            'label' => __('chat.dock.label'),
            'closeFinished' => $this->closeFinishedOf($openItems, $shownItems),
        ]);
    }

    /**
     * The records docked in the open chat, so a page reloads its dock only after changes of those records' types.
     *
     * @return list<RecordReference>
     */
    public function dockedRecords(): array
    {
        return DockItem::query()
            ->openIn($this->chat->recordId())
            ->pluck('record')
            ->map(static fn (string $record): RecordReference => RecordReference::fromText($record))
            ->values()
            ->all();
    }

    /**
     * The action that closes the cards that are done and may be closed, each by the version the page shows; none while
     * there is none.
     *
     * @param  list<DockItem>  $items
     * @param  list<DockItemData>  $shownItems
     * @return Option<PageActionData>
     */
    private function closeFinishedOf(array $items, array $shownItems): Option
    {
        $finished = array_filter(
            $shownItems,
            static fn (DockItemData $shown): bool => $shown->isFinished && $shown->close->isDefined(),
        );

        $versions = Arr::only(array_column($items, 'version', 'id'), array_column($finished, 'key'));

        return Option::when($versions !== [], fn (): PageActionData => PageActionData::ofCommand(
            __('chat.dock.close_finished_label'),
            UndockChatItemsCommand::class,
            $this->chat->recordId(),
            ['versions' => $versions],
        ));
    }
}
