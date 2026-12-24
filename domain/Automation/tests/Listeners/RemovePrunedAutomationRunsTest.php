<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use App\Engine\Records\RecordReference;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Jobs\PruneAutomationHistories;
use Domain\Automation\Listeners\RemovePrunedAutomationRuns;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RemovePrunedAutomationRuns::class)]
final class RemovePrunedAutomationRunsTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsInbox;

    public function test_lowering_the_history_count_prunes_old_lines_but_keeps_their_messages(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        $first = $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('first')));
        $second = $this->dispatch(new RunAutomationNowCommand($automation->id, RunNowData::new('second')));
        $old = RecordReference::to(AutomationRun::class, $first->id);
        $newest = RecordReference::to(AutomationRun::class, $second->id);

        $this->assertTrue(ChatMark::query()->inInbox($chat->id)->forRecord($old)->exists());

        $this->dispatch(new UpdateSettingCommand(HistoryPruner::KEPT, 1));

        $this->app->call([new PruneAutomationHistories(), 'handle']);

        $this->assertFalse(ChatMark::query()->inInbox($chat->id)->forRecord($old)->exists());
        $this->assertTrue(ChatMark::query()->inInbox($chat->id)->forRecord($newest)->exists());
        $this->assertSame($second->id, AutomationRun::query()->sole()->id);
        $this->assertSame(2, Inbox::query()->findOrFail($chat->id)->messages()->count());
    }
}
