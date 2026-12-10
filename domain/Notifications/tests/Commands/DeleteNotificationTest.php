<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\NotificationsDomain;
use Domain\Notifications\Resources\NotificationResource;

#[Tests(DeleteNotificationCommand::class)]
final class DeleteNotificationTest extends EngineTestCase
{
    public function test_the_notification_goes(): void
    {
        $notification = $this->notification();
        $this->recordEvents();

        $this->dispatch(new DeleteNotificationCommand($this->actor()->getKey(), $notification->id));

        $this->assertDatabaseCount('notifications', 0);
        $this->assertRaised(NotificationDeleted::class);
    }

    private function notification(): NotificationResource
    {
        return $this->domain(NotificationsDomain::class)->create($this->actor(), new CreateNotificationData('Task 12 is done', 'The worker finished it.', '01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}
