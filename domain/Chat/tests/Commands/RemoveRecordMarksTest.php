<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveRecordMarksCommand::class)]
final class RemoveRecordMarksTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_only_the_marks_of_the_given_records_leave_the_chat(): void
    {
        $chatId = $this->workingChat();
        $gone = RecordReference::fromText($this->bookmarkRecord());
        $kept = RecordReference::fromText($this->bookmarkRecord());

        $this->dispatch(new MarkAndDockRecordCommand($chatId, new ImmediateDockable($gone, isWaiting: true)));
        $this->dispatch(new MarkAndDockRecordCommand($chatId, new ImmediateDockable($kept, isWaiting: true)));

        $this->dispatch(new RemoveRecordMarksCommand($chatId, [$gone->toText()]));

        $this->assertFalse(ChatMark::query()->inInbox($chatId)->forRecord($gone)->exists());
        $this->assertTrue(ChatMark::query()->inInbox($chatId)->forRecord($kept)->exists());
    }
}
