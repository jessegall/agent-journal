<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Listeners;

use App\Engine\Actors\JournalActor;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Http\AutomationRunMomentReader;
use Domain\Automation\Listeners\ShowAutomationRun;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\DeskCheckRunner;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowAutomationRun::class)]
#[CoversClass(AutomationRunMomentReader::class)]
final class ShowAutomationRunTest extends EngineTestCase
{
    use AutomatesChats;
    use MakesAutomations;
    use SeedsInbox;

    public function test_a_run_has_one_quiet_line_of_the_journal_in_the_conversation(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        $this->runWhatIsDue();

        $run = AutomationRun::query()->sole();
        $mark = ChatMark::query()->inInbox($chat->id)->sole();

        $this->assertSame(RecordReference::of($run)->toText(), $mark->subject->get());
        $this->assertSame(JournalActor::ID, $mark->actor_id);

        $entries = $this->get(route('chats.show', $chat->id))->viewData('page')['props']['entries']['items'];
        $moments = array_values(array_filter(array_column($entries, 'moment')));

        $this->assertCount(1, $moments);
        $this->assertSame('Release watch', $moments[0]['label']);
        $this->assertSame($automation->id, $moments[0]['automationId']);
        $this->assertSame(__('automation.chat.send_message.done'), $moments[0]['run']['outcome']);
    }

    public function test_a_run_of_a_deleted_automation_shows_nothing_of_it(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        $this->runWhatIsDue();

        $run = AutomationRun::query()->sole();

        $this->dispatch(new DeleteAutomationCommand($automation->id));

        $this->assertSame([], $this->app->make(AutomationRunMomentReader::class)->momentsOf([$run->id]));
    }

    public function test_a_run_of_a_check_in_a_folder_the_viewer_may_not_see_shows_nothing_of_it(): void
    {
        $maker = $this->actor();
        $other = $this->newActor();
        $chat = $this->inboxWith($maker, $other);
        $failing = new DeskCheckRunner(static fn (): CheckResultData => CheckResultData::exited(1, 'failed'));

        $this->app->instance(DeskCheckRunner::class, $failing);

        $check = new CheckTriggerData($this->deskOf($maker), 'npm test', 5);
        $automation = $this->sayingOn($check, 'What is missing?', $chat->id);

        $this->dispatch(new RunCheckCommand($automation->id, $automation->version));

        $id = AutomationRun::query()->sole()->id;
        $moments = fn (): array => $this->app->make(AutomationRunMomentReader::class)->momentsOf([$id]);

        $this->assertSame([$id], array_keys($moments()));
        $this->assertSame([], $this->asActor($other, $moments));
    }
}
