<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\WaitingRecordReader;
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
use Illuminate\Support\Collection;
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
        private PageMemory $page,
        private WaitingRecordReader $waiting,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatDockData
    {
        $dock = $this->dockContents();
        $overflowCount = count($dock['overflow']);

        return ChatDockData::from([
            'chatKey' => $this->chat->recordId(),
            'items' => $dock['shown'],
            'label' => __('chat.dock.label'),
            'overflowCount' => $overflowCount,
            'overflowLabel' => trans_choice('chat.dock.overflow_label', $overflowCount),
            'closeFinished' => $this->closeFinishedOf($dock['openItems'], $dock['shown']),
        ]);
    }

    /**
     * The older cards that can be opened in the dock.
     *
     * @return list<DockItemData>
     */
    public function overflow(): array
    {
        $dock = $this->dockContents();

        return $dock['overflow'];
    }

    /**
     * The docked records that determine which changes refresh the dock.
     *
     * @return list<RecordReference>
     */
    public function dockedRecords(): array
    {
        return $this->openItems()
            ->map(self::recordOf(...))
            ->values()
            ->all();
    }

    /**
     * Shares the view of the dock between its visible and optional cards in this response.
     *
     * @return array{openItems: list<DockItem>, shown: list<DockItemData>, overflow: list<DockItemData>}
     */
    private function dockContents(): array
    {
        $key = self::class.'.contents.'.$this->chat->recordId();

        return $this->page->remember($key, $this->readDock(...));
    }

    /**
     * Keeps the cards that wait for an answer and the most recently shown information cards in view.
     *
     * @return array{openItems: list<DockItem>, shown: list<DockItemData>, overflow: list<DockItemData>}
     */
    private function readDock(): array
    {
        $cardedTypes = $this->recordCards->cardedTypes();

        $openItems = $this->openItems()
            ->filter(static fn (DockItem $item): bool => in_array(self::recordOf($item)->type, $cardedTypes, true))
            ->values()
            ->all();

        $itemsWithCard = $this->itemCards->itemsOf($openItems);

        if (count($itemsWithCard) <= DockItem::OPEN_CARD_LIMIT) {
            return [
                'openItems' => $openItems,
                'shown' => $itemsWithCard,
                'overflow' => [],
            ];
        }

        $recordsByKey = array_column($openItems, 'record', 'id');

        $references = array_map(
            static fn (DockItemData $item): RecordReference => RecordReference::fromText($recordsByKey[$item->key]),
            $itemsWithCard,
        );

        $waiting = $this->waiting->waitingAmong($references);
        $waitingRecords = array_map(static fn (RecordReference $record): string => $record->toText(), $waiting);
        $waitingByRecord = array_fill_keys($waitingRecords, true);
        $keptWaiting = array_filter($openItems, static fn (DockItem $item): bool => $item->is_waiting);
        $keptWaitingKeys = array_fill_keys(array_column($keptWaiting, 'id'), true);

        $waitingItems = array_filter(
            $itemsWithCard,
            static fn (DockItemData $item): bool => isset($keptWaitingKeys[$item->key])
                || isset($waitingByRecord[$recordsByKey[$item->key]]),
        );

        $otherItems = array_diff_key($itemsWithCard, $waitingItems);
        $otherLimit = max(1, DockItem::OPEN_CARD_LIMIT - count($waitingItems));
        $shown = $waitingItems + array_slice($otherItems, -$otherLimit, preserve_keys: true);

        ksort($shown);

        return [
            'openItems' => $openItems,
            'shown' => array_values($shown),
            'overflow' => array_values(array_diff_key($itemsWithCard, $shown)),
        ];
    }

    /**
     * The record the card shows.
     */
    private static function recordOf(DockItem $item): RecordReference
    {
        return RecordReference::fromText($item->record);
    }

    /**
     * The cards that are open in the chat, also those of a record that has no card now, in the order they show.
     *
     * @return Collection<int, DockItem>
     */
    private function openItems(): Collection
    {
        $items = DockItem::query()->openIn($this->chat->recordId())->inShownOrder();

        return $this->page->remember(
            self::class.$this->chat->recordId(),
            static fn (): Collection => $items->inParts()->collect(),
        );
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
