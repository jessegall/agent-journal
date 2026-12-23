<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\PanelListReader;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\PanelItemSourceRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Override;

/**
 * The records the open tab of a chat lists, each opening in the panel.
 *
 * @implements PageResolver<PanelListData>
 */
final readonly class PanelRecordItemsDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $chat,
        private RecordPanelRegistry $panels,
        private PanelItemSourceRegistry $sources,
        private Journal $journal,
        private PanelListReader $lists,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): PanelListData
    {
        $routeName = $this->chat->routeName();

        return $this->panels->listPageOfRoute($routeName)
            ->map($this->listOfPage(...))
            ->getOrElse(new PanelListData([], [], []));
    }

    /**
     * The records the tab lists.
     *
     * @param  class-string  $page
     * @return PanelListData
     */
    private function listOfPage(string $page): PanelListData
    {
        $recordClass = ListsRecords::of($page)->model;
        $records = $this->recordsOf($recordClass, $this->chat->recordId());
        $entries = $this->sources->sourceOf($recordClass)->entriesOf(array_column($records, 'id'));

        return $this->lists->listOf($entries, $this->itemsOf($recordClass, ?));
    }

    /**
     * The records with these ids as items that open in the panel.
     *
     * @param  class-string<RootModel>  $recordClass
     * @param  list<string>  $recordIds
     * @return list<PanelItemData>
     */
    private function itemsOf(string $recordClass, array $recordIds): array
    {
        $inboxId = $this->chat->recordId();
        $items = [];

        foreach ($this->sources->sourceOf($recordClass)->itemsOf($recordIds) as $item) {
            foreach ($this->panels->addressOf($inboxId, RecordReference::to($recordClass, $item->key)) as $href) {
                $items[] = $item->opensAt($href);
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
}
