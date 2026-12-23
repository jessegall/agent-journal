<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Tests\Support\AutomatesChats;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RemoveRecordMarksCommand::class)]
final class RemoveRecordMarksTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsInbox;

    public function test_only_the_marks_of_the_given_records_leave_the_chat(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        $first = $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $second = $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('second')));
        $gone = RecordReference::to(AutomationRun::class, $first->id);
        $kept = RecordReference::to(AutomationRun::class, $second->id);

        $this->dispatch(new RemoveRecordMarksCommand($chat->id, [$gone->toText()]));

        $this->assertFalse(ChatMark::query()->inInbox($chat->id)->forRecord($gone)->exists());
        $this->assertTrue(ChatMark::query()->inInbox($chat->id)->forRecord($kept)->exists());
    }
}
