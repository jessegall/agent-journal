<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Override;

/**
 * The records the open tab of a chat lists, each opening in the panel.
 *
 * @implements PageResolver<list<ListPageItemData>>
 */
final readonly class PanelRecordItemsDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $chat,
        private RecordPanelRegistry $panels,
        private RecordCardRegistry $cards,
        private Journal $journal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $routeName = $this->chat->routeName();

        return $this->panels->listPageOfRoute($routeName)->map($this->itemsOfPage(...))->getOrElse([]);
    }

    /**
     * The records of the tab as list items.
     *
     * @param  class-string  $page
     * @return list<ListPageItemData>
     */
    private function itemsOfPage(string $page): array
    {
        $inboxId = $this->chat->recordId();
        $records = $this->recordsOf(ListsRecords::of($page)->model, $inboxId);
        $cards = $this->cards->cardsOf($records);
        $items = [];

        foreach ($records as $record) {
            foreach (Option::fromArraysValue($cards, $record->toText()) as $card) {
                foreach ($this->panels->addressOf($inboxId, $record) as $href) {
                    $items[] = self::listItemOf($record, $card, $href);
                }
            }
        }

        return $items;
    }

    /**
     * The records of the class the chat's tab lists: those with an open card in the order the dock shows them, or, where
     * their domain says which ones the chat used, those and every one that was ever docked, the newest first.
     *
     * @param  class-string<RootModel>  $recordClass
     * @param  string  $inboxId
     * @return list<RecordReference>
     */
    private function recordsOf(string $recordClass, string $inboxId): array
    {
        $sources = $this->journal->extensions()->implementing(ChatRecordSource::class);
        $ofRecord = Option::fromArraysValue($sources->groupedBy(ForRecord::class, 'model'), $recordClass);

        if ($ofRecord->isEmpty()) {
            $shown = DockItem::query()->openIn($inboxId)->inShownOrder();

            return self::dockedRecordsOf($recordClass, $shown->pluck('record')->values()->all());
        }

        $everDocked = DockItem::query()->inInbox($inboxId)->pluck('record');
        $docked = self::dockedRecordsOf($recordClass, $everDocked->values()->all());

        $used = array_map(
            static fn (ChatRecordSource $source): array => $source->recordIdsIn($inboxId),
            $ofRecord->get()->make(),
        );

        $ids = array_unique([...array_merge(...$used), ...array_column($docked, 'id')]);

        rsort($ids);

        return array_map(RecordReference::to($recordClass, ?), $ids);
    }

    /**
     * The docked records that are of the class.
     *
     * @param  class-string<RootModel>  $recordClass
     * @param  list<string>  $docked
     * @return list<RecordReference>
     */
    private static function dockedRecordsOf(string $recordClass, array $docked): array
    {
        $records = array_map(RecordReference::fromText(...), $docked);
        $ofClass = array_filter($records, static fn (RecordReference $record): bool => $record->isOf($recordClass));

        return array_values($ofClass);
    }

    /**
     * The record as a line of the tab: its title, what it is, and the address that opens it in the panel.
     */
    private static function listItemOf(RecordReference $record, RecordCardData $card, string $href): ListPageItemData
    {
        return ListPageItemData::from([
            'key' => $record->id,
            'label' => $card->title,
            'line' => $card->label,
            'href' => $href,
            'icon' => $card->icon,
        ]);
    }
}
