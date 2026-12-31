<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockRecordCommand::class)]
final class DockRecordTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_docked_record_gets_its_card_and_its_one_entry_in_the_chat(): void
    {
        $chatId = $this->dockChat();
        $record = RecordReference::fromText($this->bookmarkRecord());

        $this->dispatch(new DockRecordCommand($chatId, $record));

        $this->assertSame(1, ChatMark::query()->inInbox($chatId)->forRecord($record)->count());
        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }
}
