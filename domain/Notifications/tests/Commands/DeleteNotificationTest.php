<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\Tests\Support\SeedsNotifications;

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
}
