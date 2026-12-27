<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Actions;

use App\Engine\Actors\JournalActor;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Data\AutomatedMessageData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\AutomatedMessageWriter;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(SendMessage::class)]
#[CoversClass(AutomatedMessageData::class)]
#[CoversClass(AutomatedMessageWriter::class)]
#[TestSubject(SendMessage::class)]
final class SendMessageTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsInbox;

    public function test_the_message_stands_once_in_the_chat_and_is_the_receipt_of_the_run(): void
    {
        $user = $this->actor();
        $chat = $this->inboxWith($user, $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        $this->runWhatIsDue();

        $run = AutomationRun::query()->sole();

        $this->app->call([new PerformAutomationRun($run->id), 'handle']);

        $message = Inbox::query()->findOrFail($chat->id)->messages()->sole();

        $this->assertSame('What is missing?', $message->body);
        $this->assertSame(JournalActor::ID, $message->actor_id);

        $this->assertTrue($this->app->make(LinkReader::class)->isLinked(
            RecordReference::to(Message::class, $message->id),
            RecordReference::of($run),
        ));

        $this->assertSame(RunStatus::Succeeded, $run->status);
        $this->assertSame(RecordReference::to(Message::class, $message->id)->toText(), $run->receipt->get());
        $this->assertSame(AutomationStatus::Done, Automation::query()->findOrFail($automation->id)->status);
    }

    public function test_an_automation_that_says_nothing_is_not_saved(): void
    {
        $chat = $this->inboxWith($this->actor());

        $this->assertThrows(fn () => $this->saying('  ', $chat->id), ValidationException::class);
        $this->assertDatabaseCount('automations', 0);
    }

    public function test_retry_reuses_a_message_that_was_sent_before_the_receipt_was_lost(): void
    {
        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $automation = $this->saying('What is missing?', $chat->id);

        Queue::fakeFor($this->runWhatIsDue(...), [PerformAutomationRun::class]);

        $run = AutomationRun::query()->sole();

        $message = $this->app->make(AutomatedMessageWriter::class)->write($chat->id, $run->id, 'What is missing?');

        new PerformAutomationRun($run->id)->failed();

        $this->assertSame(RunStatus::Failed, $run->refresh()->status);

        $retried = $this->dispatch(new TryAutomationRunAgainCommand($automation->id, $run->id));

        $this->assertSame($run->id, $retried->id);
        $this->assertSame(RunStatus::Succeeded, $run->refresh()->status);
        $this->assertSame($message->toText(), $run->receipt->get());
        $this->assertDatabaseCount('automation_runs', 1);
        $this->assertSame($message->id, Inbox::query()->findOrFail($chat->id)->messages()->sole()->id);
    }

    public function test_a_maker_who_may_only_read_along_by_then_says_nothing(): void
    {
        $owner = $this->actor();
        $maker = $this->newActor();
        $chat = $this->inboxWith($owner, $maker);

        $automation = $this->asActor($maker, fn (): AutomationResource => $this->saying('Hello', $chat->id));

        $this->dispatch(new ChangeInboxAccessCommand($chat->id, $maker->actorId(), InboxAccess::Read));
        $this->runWhatIsDue();

        $this->assertSame(RunStatus::Failed, AutomationRun::query()->sole()->status);
        $this->assertSame(AutomationStatus::NeedsYou, Automation::query()->findOrFail($automation->id)->status);
        $this->assertTrue(Inbox::query()->findOrFail($chat->id)->messages()->doesntExist());
    }
}
