<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Data\PanelItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Chat\Exceptions\RecordCardConflict;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordPanelRegistry;
use Illuminate\Support\Collection;
use Override;

/**
 * The records the open tab of a chat lists, each opening in the panel.
 *
 * @implements PageResolver<list<PanelItemData>>
 */
final readonly class PanelRecordItemsDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $chat,
        private RecordPanelRegistry $panels,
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
     * The records of the tab as items that open in the panel, group by group.
     *
     * @param  class-string  $page
     * @return list<PanelItemData>
     */
    private function itemsOfPage(string $page): array
    {
        $recordClass = ListsRecords::of($page)->model;
        $inboxId = $this->chat->recordId();
        $recordIds = array_column($this->recordsOf($recordClass, $inboxId), 'id');
        $items = [];

        foreach ($this->sourceOf($recordClass)->itemsOf($recordIds) as $item) {
            foreach ($this->panels->addressOf($inboxId, RecordReference::to($recordClass, $item->key)) as $href) {
                $items[] = $item->opensAt($href);
            }
        }

        return new Collection($items)->sortBy(static fn (PanelItemData $item): int => $item->groupPosition())->values()->all();
    }

    /**
     * What gives the records of the class as items of their tab.
     *
     * @param  class-string<RootModel>  $recordClass
     */
    private function sourceOf(string $recordClass): PanelItemSource
    {
        $sources = $this->journal->extensions()->implementing(PanelItemSource::class);
        $ofRecord = $sources->keyedBy(ForRecord::class, 'model', RecordCardConflict::twoItemSources(...));

        return $ofRecord[$recordClass]->make();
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
