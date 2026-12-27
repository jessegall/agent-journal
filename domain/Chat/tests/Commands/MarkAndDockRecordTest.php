<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MarkAndDockRecordCommand::class)]
final class MarkAndDockRecordTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_the_record_gets_its_mark_and_then_its_card_in_the_chat(): void
    {
        $chatId = $this->workingChat();
        $record = RecordReference::fromText($this->bookmarkRecord());

        $this->dispatch(new MarkAndDockRecordCommand($chatId, new ImmediateDockable($record, isWaiting: true)));

        $this->assertSame(1, ChatMark::query()->forRecord($record)->count());
        $this->assertTrue(DockItem::query()->openIn($chatId)->option()->isDefined());
    }
}
