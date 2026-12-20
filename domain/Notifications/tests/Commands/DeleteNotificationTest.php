<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteNotificationCommand::class)]
final class DeleteNotificationTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_the_notification_goes(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->recordEvents();

        $this->dispatch(new DeleteNotificationCommand($notification->id));

        $this->assertDatabaseCount('notifications', 0);
        $this->assertRaised(NotificationDeleted::class);
    }

    public function test_a_notification_that_moved_to_another_mailbox_stays(): void
    {
        $this->actor();

        $moved = $this->notificationFor($this->newActor()->actorId());

        $this->recordEvents();

        $this->assertThrows(
            fn () => $this->dispatch(new DeleteNotificationCommand($moved->id)),
            RecordMissing::class,
        );

        $this->assertDatabaseHas('notifications', ['id' => $moved->id]);
        $this->assertNotRaised(NotificationDeleted::class);
    }
}
