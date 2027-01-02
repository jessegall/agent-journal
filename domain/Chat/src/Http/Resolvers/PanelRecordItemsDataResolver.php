<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\PageMemory;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\PanelListReader;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Contracts\ChatAwareItemSource;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\PanelItemSourceRegistry;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Override;

/**
 * The records the open tab of a chat lists, each opening in the panel.
 *
 * @implements PageResolver<PanelListData>
 */
final class PanelRecordItemsDataResolver implements PageResolver
{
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
        private readonly PageMemory $page,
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
     * The broadcasts after which the tab is read again: a record is docked in the chat, comes into it in a way its own domain
     * names, or changes while it is listed. A message or a command changes nothing in the list by itself.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $events = [DataResolver::broadcastNameAt(DockItemEvent::class, $this->chat->place())];

        foreach ($this->recordClass() as $recordClass) {
            $items = $this->sources->sourceOf($recordClass);

            if ($items instanceof ChatAwareItemSource) {
                array_push($events, ...$items->changeEventsIn($this->chat->recordId()));
            }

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
        $entries = $this->sourceInChat($recordClass)->entriesOf(array_column($records, 'id'));

        return $this->lists->listOf($entries, $this->itemsOf($recordClass, ?));
    }

    /**
     * What gives the records of the class as items in this chat.
     *
     * @param  class-string<RootModel>  $recordClass
     * @return PanelItemSource
     */
    private function sourceInChat(string $recordClass): PanelItemSource
    {
        $source = $this->sources->sourceOf($recordClass);

        if ($source instanceof ChatAwareItemSource) {
            return $source->inChat($this->chat->recordId());
        }

        return $source;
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

        foreach ($this->sourceInChat($recordClass)->itemsOf($recordIds) as $item) {
            foreach ($this->panels->addressOf($inboxId, RecordReference::to($recordClass, $item->key)) as $href) {
                $items[] = $item->opensAt($href);
            }
        }

        return $items;
    }

    /**
     * The records of the class the chat's tab lists: those with an open card in the order the dock shows them, or, where
     * their domain says which ones the chat used, the newest of those and of all that were ever docked. A private record the
     * viewer may not see is left out.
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
        $cards = DockItem::query()->forRecordsOf($recordClass);

        if ($sources === []) {
            return self::recordsOn($cards->openIn($inboxId)->inShownOrder());
        }

        $used = array_map($this->idsUsedBy(?, $inboxId, $recordClass), $sources);

        $ids = array_unique(array_merge(...$used));

        rsort($ids);

        return array_map(RecordReference::to($recordClass, ?), array_slice($ids, 0, QueryLimit::RECORD_LIMIT));
    }

    /**
     * The newest records of the class ever docked in the chat.
     *
     * @param  string  $inboxId
     * @param  class-string<RootModel>  $recordClass
     * @return list<string>
     */
    private function dockedIdsIn(string $inboxId, string $recordClass): array
    {
        return $this->page->remember(self::class.'.docked.'.$inboxId.'.'.$recordClass, function () use (
            $inboxId,
            $recordClass,
        ): array {
            $cards = DockItem::query()->forRecordsOf($recordClass);
            $records = self::recordsOn($cards->inInbox($inboxId)->latest('record')->limit(ChatRecordSource::LIMIT));

            return array_column($records, 'id');
        });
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
     * The records the cards show.
     *
     * @param  ModelQuery<DockItem>  $cards
     * @return list<RecordReference>
     */
    private static function recordsOn(ModelQuery $cards): array
    {
        return array_map(RecordReference::fromText(...), $cards->pluck('record')->values()->all());
    }

    /**
     * The ids of the records the source finds used in the chat.
     *
     * @param  ChatRecordSource  $source
     * @param  string  $inboxId
     * @param  class-string<RootModel>  $recordClass
     * @return array<array-key, string>
     */
    private function idsUsedBy(ChatRecordSource $source, string $inboxId, string $recordClass): array
    {
        return $source->recordIdsIn($inboxId, $this->dockedIdsIn($inboxId, $recordClass, ...));
    }
}
