<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateNotificationCommand::class)]
final class UpdateNotificationTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotifications;

    private const string NEW_TITLE = 'Task 12 is done and merged';

    public function test_the_segments_given_change(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateNotificationCommand(
                [$notification->id],
                UpdateNotificationData::new(self::NEW_TITLE),
            ),
        );

        $this->assertSame(self::NEW_TITLE, $updated[0]->title);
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

    public function test_an_agent_changes_nothing_when_one_is_of_somebody_else(): void
    {
        $mailbox = $this->actor()->actorId();
        $first = $this->notificationFor($mailbox);
        $moved = $this->notificationFor($this->newActor()->actorId());
        $data = UpdateNotificationData::fromNotificationStatus(NotificationStatus::Read);

        $this->recordEvents();

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch(new UpdateNotificationCommand([$first->id, $moved->id], $data))),
            RecordMissing::class,
        );

        $this->assertDatabaseMissing('notifications', ['status' => NotificationStatus::Read->value]);
        $this->assertNotRaised(NotificationUpdated::class);
    }
}
