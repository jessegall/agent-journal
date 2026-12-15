<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\NotificationsApi;
use Domain\Notifications\Resources\NotificationResource;

#[CommandTest(DeleteNotificationCommand::class)]
final class DeleteNotificationTest extends EngineTestCase
{
    public function test_the_notification_goes(): void
    {
        $notification = $this->notification();

        $this->recordEvents();

        $this->dispatch(new DeleteNotificationCommand($notification->id));

        $this->assertDatabaseCount('notifications', 0);
        $this->assertRaised(NotificationDeleted::class);
    }

    private function notification(): NotificationResource
    {
        $this->actor();

        return $this->domain(NotificationsApi::class)->create(CreateNotificationData::from([
            'title' => 'Task 12 is done',
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}
