<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\DockedRecordMarker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockedRecordMarker::class)]
final class DockedRecordMarkerTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_card_keeps_its_one_entry_when_closed_and_docked_again(): void
    {
        $chatId = $this->dockChat();
        $item = $this->dockBookmark($chatId);

        $this->assertSame(1, $this->entriesOf($chatId, $item->record));

        $this->dispatch(new UndockItemCommand($chatId, $item->id, UndockItemData::new()));

        $this->assertSame(1, $this->entriesOf($chatId, $item->record));

        $this->dispatch(new CreateDockItemCommand($chatId, CreateDockItemData::new($item->record)));

        $this->assertSame(1, $this->entriesOf($chatId, $item->record));
    }

    public function test_a_record_offered_to_a_dock_without_room_still_stands_in_the_chat(): void
    {
        $chatId = $this->dockChat();

        foreach (range(1, DockItem::OPEN_CARD_LIMIT) as $number) {
            $item = $this->dockBookmark($chatId, "List {$number}");
            $pin = UpdateDockItemData::new($item->version, DockItemPinData::from(['isPinned' => true]));

            $this->dispatch(new UpdateDockItemCommand($chatId, $item->id, $pin));
        }

        $record = $this->bookmarkRecord('One more');

        $this->dispatch(new DockRecordCommand($chatId, RecordReference::fromText($record)));

        $this->assertSame(1, $this->entriesOf($chatId, $record));
        $this->assertSame(DockItem::OPEN_CARD_LIMIT, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * How many entries the chat has for the record.
     */
    private function entriesOf(string $chatId, string $record): int
    {
        return ChatMark::query()->inInbox($chatId)->forRecord(RecordReference::fromText($record))->count();
    }
}
