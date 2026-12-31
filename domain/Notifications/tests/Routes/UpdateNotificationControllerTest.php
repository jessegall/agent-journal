<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Routes;

use App\Http\Actions\ReaderActionAddress;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Http\Controllers\UpdateNotificationController;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateNotificationController::class)]
final class UpdateNotificationControllerTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_the_recipient_marks_the_notification_read(): void
    {
        $viewed = $this->notificationFor($this->actor()->actorId());

        $this->from('/notifications')->post(ReaderActionAddress::of(UpdateNotificationCommand::class, $viewed->id), [
            'status' => NotificationStatus::Read->value,
        ])->assertRedirect('/notifications');

        $this->assertDatabaseHas('notifications', [
            'id' => $viewed->id,
            'status' => NotificationStatus::Read->value,
        ]);
    }

    public function test_the_open_action_marks_the_viewers_notification_read(): void
    {
        $viewed = $this->notificationFor($this->actor()->actorId());
        $read = NotificationStatus::Read->value;

        $this->post(ReaderActionAddress::of(UpdateNotificationCommand::class, $viewed->id, ['status' => $read]))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', ['id' => $viewed->id, 'status' => $read]);
    }

    public function test_the_command_has_no_other_address(): void
    {
        $viewed = $this->notificationFor($this->actor()->actorId());

        $this->withExceptionHandling();

        $this->post(ReaderActionAddress::withoutRecord(UpdateNotificationCommand::class), [
            'notifications' => [$viewed->id],
            'status' => NotificationStatus::Read->value,
        ])->assertNotFound();
    }
}
