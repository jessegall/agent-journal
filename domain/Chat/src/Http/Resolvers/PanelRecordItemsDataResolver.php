<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\PanelListReader;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\PanelItemSourceRegistry;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Inboxes\Events\InboxEvent;
use Override;

/**
 * The records the open tab of a chat lists, each opening in the panel.
 *
 * @implements PageResolver<PanelListData>
 */
final class PanelRecordItemsDataResolver implements PageResolver
{
    /**
     * The event groups that put another record in the chat.
     */
    private const array CHAT_EVENTS = [InboxEvent::class, DockItemEvent::class, LinkEvent::class];

    /**
     * The records the tab lists, read once for the request.
     *
     * @var list<RecordReference>
     */
    private array $records;

    public function __construct(
        private readonly ChatRequest $chat,
        private readonly RecordPanelRegistry $panels,
        private readonly PanelItemSourceRegistry $sources,
        private readonly Journal $journal,
        private readonly PanelListReader $lists,
        private readonly RecordCardRegistry $cards,
        private readonly RecordTypeRegistry $types,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): PanelListData
    {
        return $this->recordClass()->map($this->listOf(...))->getOrElse(new PanelListData([], [], []));
    }

    /**
     * The broadcasts after which the tab is read again: the chat gets or loses a record, an agent of the chat makes one,
     * or a listed record changes. A message or a command changes nothing in the list by itself.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $events = DataResolver::broadcastNamesAt(self::CHAT_EVENTS, [$this->chat->place()]);

        foreach ($this->recordClass() as $recordClass) {
            foreach ($this->chatSourcesOf($recordClass) as $source) {
                array_push($events, ...$source->arrivalEventsIn($this->chat->recordId()));
            }

            array_push($events, ...$this->cards->eventsOfEvery($this->recordsOf($recordClass)));
        }

        return array_values(array_unique($events));
    }

    /**
     * The model whose records the tab lists; none for a page that is no such tab.
     *
     * @return Option<class-string<RootModel>>
     */
    private function recordClass(): Option
    {
        return $this->panels->listPageOfRoute($this->chat->routeName())
            ->map(static fn (string $page): string => ListsRecords::of($page)->model);
    }

    /**
     * The records of the class in the chat.
     *
     * @param  class-string<RootModel>  $recordClass
     * @return PanelListData
     */
    private function listOf(string $recordClass): PanelListData
    {
        $records = $this->recordsOf($recordClass);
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
     * their domain says which ones the chat used, those and every one that was ever docked, the newest first. A private
     * record the viewer may not see is left out.
     *
     * @param  class-string<RootModel>  $recordClass
     * @return list<RecordReference>
     */
    private function recordsOf(string $recordClass): array
    {
        return $this->records ??= $this->shownRecordsIn($this->chat->recordId(), $recordClass);
    }

    /**
     * Those records, without the private ones the viewer may not see.
     *
     * @param  string  $inboxId
     * @param  class-string<RootModel>  $recordClass
     * @return list<RecordReference>
     */
    private function shownRecordsIn(string $inboxId, string $recordClass): array
    {
        return $this->types->withoutHidden($recordClass, $this->recordsIn($inboxId, $recordClass));
    }

    /**
     * Those records, read from the chat.
     *
     * @param  string  $inboxId
     * @param  class-string<RootModel>  $recordClass
     * @return list<RecordReference>
     */
    private function recordsIn(string $inboxId, string $recordClass): array
    {
        $sources = $this->chatSourcesOf($recordClass);

        if ($sources === []) {
            $shown = DockItem::query()->openIn($inboxId)->inShownOrder();

            return self::dockedRecordsOf($recordClass, $shown->pluck('record')->values()->all());
        }

        $everDocked = DockItem::query()->inInbox($inboxId)->pluck('record');
        $docked = self::dockedRecordsOf($recordClass, $everDocked->values()->all());

        $used = array_map(
            static fn (ChatRecordSource $source): array => $source->recordIdsIn($inboxId),
            $sources,
        );

        $ids = array_unique([...array_merge(...$used), ...array_column($docked, 'id')]);

        rsort($ids);

        return array_map(RecordReference::to($recordClass, ?), $ids);
    }

    /**
     * What says which records of the class a chat used; empty when their domain does not.
     *
     * @param  class-string<RootModel>  $recordClass
     * @return list<ChatRecordSource>
     */
    private function chatSourcesOf(string $recordClass): array
    {
        $sources = $this->journal->extensions()->implementing(ChatRecordSource::class);

        return Option::fromArraysValue($sources->groupedBy(ForRecord::class, 'model'), $recordClass)
            ->map(static fn (ClassSelection $ofRecord): array => $ofRecord->make())
            ->getOrElse([]);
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
