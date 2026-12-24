<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Docking\ImmediateDockable;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Models\Question;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RemoveRecordMarksCommand::class)]
final class RemoveRecordMarksTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_only_the_marks_of_the_given_records_leave_the_chat(): void
    {
        $chat = $this->chatOf($this->actor());
        $gone = RecordReference::to(Question::class, $this->question()->id);
        $kept = RecordReference::to(Question::class, $this->question()->id);

        $this->dispatch(new ShowRecordCommand($chat->id, new ImmediateDockable($gone, isWaiting: true)));
        $this->dispatch(new ShowRecordCommand($chat->id, new ImmediateDockable($kept, isWaiting: true)));

        $this->dispatch(new RemoveRecordMarksCommand($chat->id, [$gone->toText()]));

        $this->assertFalse(ChatMark::query()->inInbox($chat->id)->forRecord($gone)->exists());
        $this->assertTrue(ChatMark::query()->inInbox($chat->id)->forRecord($kept)->exists());
    }
}
