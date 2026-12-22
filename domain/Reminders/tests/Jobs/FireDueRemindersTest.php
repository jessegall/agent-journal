<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Jobs;

use App\Engine\Actors\CurrentActor;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\FireReminder\FireReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Jobs\FireDueReminders;
use Domain\Reminders\Models\Reminder;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(FireDueReminders::class)]
final class FireDueRemindersTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_is_told_once_in_its_chat_when_its_reminder_is_due(): void
    {
        Queue::fake([ReplyToNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

        $this->asActor($agent, fn () => $this->remind('Look at the tests'));

        $this->fire();
        Queue::assertNothingPushed();

        $this->travel(2)->minutes();
        $this->fire();
        $this->fire();

        Queue::assertPushed(ReplyToNotice::class, 1);
        Queue::assertPushed(ReplyToNotice::class, static fn (ReplyToNotice $told): bool => $told->inboxId === $chat->id
            && $told->actorId === $agent->actorId()
            && str_contains($told->notice, 'Look at the tests'));

        $this->assertSame(ReminderStatus::Done, Reminder::query()->sole()->status);
    }

    public function test_a_user_gets_a_notification(): void
    {
        $user = $this->actor();

        $this->remind('Call Ada');
        $this->travel(2)->minutes();
        $this->fire();

        $this->assertDatabaseHas('notifications', ['text' => 'Call Ada', 'recipient' => $user->actorId()]);
    }

    public function test_a_reminder_snoozed_after_it_was_picked_waits_on(): void
    {
        $this->actor();
        $this->remind('Call Ada');
        $reminderId = Reminder::query()->sole()->id;

        $this->app->make(CurrentActor::class)->withoutActor(
            fn () => $this->dispatch(new FireReminderCommand($reminderId)),
        );

        $this->assertSame(ReminderStatus::Waiting, Reminder::query()->sole()->status);
    }

    private function remind(string $title): void
    {
        $this->dispatch(new CreateReminderCommand(CreateReminderData::new($title, now()->addMinute()->toImmutable())));
    }

    private function fire(): void
    {
        $this->app->make(CurrentActor::class)->withoutActor(
            fn () => $this->app->call([new FireDueReminders(), 'handle']),
        );
    }
}
