<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Routes;

use App\Http\Actions\ReaderActionAddress;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Http\Controllers\DeleteNotificationController;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(DeleteNotificationController::class)]
final class DeleteNotificationControllerTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_the_recipient_deletes_the_notification(): void
    {
        $viewed = $this->notificationFor($this->actor()->actorId());

        $this->post(ReaderActionAddress::of(DeleteNotificationCommand::class, $viewed->id))->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $viewed->id]);
    }

    public function test_a_notification_of_somebody_else_stays(): void
    {
        $this->actor();

        $hidden = $this->notificationFor($this->newActor()->actorId());

        $this->withExceptionHandling();
        $this->post(ReaderActionAddress::of(DeleteNotificationCommand::class, $hidden->id))->assertNotFound();

        $this->assertDatabaseHas('notifications', ['id' => $hidden->id]);
    }
}
