<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\NotificationsStore;
use Domain\Notifications\Resources\NotificationResource;

#[Tests(UpdateNotificationCommand::class)]
final class UpdateNotificationTest extends EngineTestCase
{
    private const string SAMPLE_TASK_12_IS = 'Task 12 is done and merged';

    public function test_the_parts_given_change(): void
    {
        $notification = $this->notification();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateNotificationCommand($this->actor()->getKey(), $notification->id, new UpdateNotificationData(title: self::SAMPLE_TASK_12_IS)));

        $this->assertSame(self::SAMPLE_TASK_12_IS, $updated->title);
        $this->assertRaised(NotificationUpdated::class);
    }

    private function notification(): NotificationResource
    {
        return $this->domain(NotificationsStore::class)->create($this->actor(), new CreateNotificationData('Task 12 is done', 'The worker finished it.', '01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}
