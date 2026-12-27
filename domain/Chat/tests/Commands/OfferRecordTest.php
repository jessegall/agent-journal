<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\OfferRecord\OfferRecordCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(OfferRecordCommand::class)]
final class OfferRecordTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_record_that_shows_without_a_mark_only_gets_its_card(): void
    {
        $chatId = $this->dockChat();
        $record = RecordReference::fromText($this->bookmarkRecord());

        $this->dispatch(new OfferRecordCommand($chatId, $record));

        $this->assertSame(0, ChatMark::query()->inInbox($chatId)->forRecord($record)->count());
        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }
}
