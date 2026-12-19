<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Tests\Support\SeedsNotifications;

#[Tests(UpdateUnreadNotificationsController::class)]
final class UpdateUnreadNotificationsControllerTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_a_post_marks_every_unread_notification_of_the_actor_read(): void
    {
        $actor = $this->actor();

        $this->notificationFor($actor->actorId());
        $this->notificationFor($actor->actorId());

        $this->from('/notifications')->post('/notifications/unread')->assertRedirect('/notifications');

        $this->assertDatabaseMissing('notifications', ['status' => 'unread']);
        $this->assertSame(0, Notification::query()->unreadFor($actor->actorId())->count());
    }
}
