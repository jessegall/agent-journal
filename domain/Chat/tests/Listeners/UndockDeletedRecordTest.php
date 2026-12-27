<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Listeners\UndockDeletedRecord;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Contracts\Events\Dispatcher;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(UndockDeletedRecord::class)]
final class UndockDeletedRecordTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_record_leaves_no_open_card_also_when_it_was_pinned(): void
    {
        $chatId = $this->workingChat();
        $deleted = $this->dockBookmark($chatId, 'Old list');
        $kept = $this->dockBookmark($chatId, 'Stock list');
        $pinned = UpdateDockItemData::new($deleted->version, new DockItemPinData(true));

        $this->dispatch(new UpdateDockItemCommand($chatId, $deleted->id, $pinned));

        $record = RecordReference::fromText($this->storedDockItem($deleted->id)->record);

        $this->app->make(Dispatcher::class)->dispatch(self::deletionOf($record));

        $this->assertSame([$kept->id], DockItem::query()->openIn($chatId)->pluck('id')->all());
    }

    /**
     * The event of a domain that deleted the record.
     */
    private static function deletionOf(RecordReference $record): RecordDeletedEvent
    {
        return new readonly class($record) implements RecordDeletedEvent
        {
            public function __construct(private RecordReference $record) {}

            /**
             * {@inheritDoc}
             */
            #[Override]
            public function deletedRecord(): RecordReference
            {
                return $this->record;
            }
        };
    }
}
