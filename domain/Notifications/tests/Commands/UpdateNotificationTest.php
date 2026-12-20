<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateNotificationCommand::class)]
final class UpdateNotificationTest extends EngineTestCase
{
    use SeedsNotifications;

    private const string SAMPLE_TASK_12_IS = 'Task 12 is done and merged';

    public function test_the_segments_given_change(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateNotificationCommand(
                [$notification->id],
                UpdateNotificationData::new(self::SAMPLE_TASK_12_IS),
            ),
        );

        $this->assertSame(self::SAMPLE_TASK_12_IS, $updated[0]->title);
        $this->assertRaised(NotificationUpdated::class);
    }

    public function test_the_chosen_notifications_change_each_raising_an_event(): void
    {
        $mailbox = $this->actor()->actorId();
        $first = $this->notificationFor($mailbox);
        $second = $this->notificationFor($mailbox);

        $this->recordEvents();

        $this->dispatch(new UpdateNotificationCommand([
            $first->id,
            $second->id,
        ], UpdateNotificationData::fromNotificationStatus(NotificationStatus::Read)));

        $this->assertDatabaseHas('notifications', [
            'id' => $first->id,
            'status' => NotificationStatus::Read->value,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $second->id,
            'status' => NotificationStatus::Read->value,
        ]);

        $this->assertRaisedTimes(NotificationUpdated::class, 2);
    }

    public function test_nothing_changes_when_one_moved_to_another_mailbox(): void
    {
        $mailbox = $this->actor()->actorId();
        $first = $this->notificationFor($mailbox);
        $moved = $this->notificationFor($this->newActor()->actorId());
        $data = UpdateNotificationData::fromNotificationStatus(NotificationStatus::Read);

        $this->recordEvents();

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateNotificationCommand([$first->id, $moved->id], $data)),
            RecordMissing::class,
        );

        $this->assertDatabaseMissing('notifications', ['status' => NotificationStatus::Read->value]);
        $this->assertNotRaised(NotificationUpdated::class);
    }
}
