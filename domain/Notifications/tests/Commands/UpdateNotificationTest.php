<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\NotificationsApi;
use Domain\Notifications\Resources\NotificationResource;

#[CommandTest(UpdateNotificationCommand::class)]
final class UpdateNotificationTest extends EngineTestCase
{
    private const string SAMPLE_TASK_12_IS = 'Task 12 is done and merged';

    public function test_the_segments_given_change(): void
    {
        $notification = $this->notification();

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
        $first = $this->notification();
        $second = $this->notification();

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

    private function notification(): NotificationResource
    {
        $this->actor();

        return $this->domain(NotificationsApi::class)->create(
            title: 'Task 12 is done',
            text: 'The worker finished it.',
            recipient: '01JAAAAAAAAAAAAAAAAAAAAAAA',
        );
    }
}
