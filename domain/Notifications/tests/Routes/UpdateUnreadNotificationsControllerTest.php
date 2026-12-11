<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsStore;

#[Tests(UpdateUnreadNotificationsController::class)]
final class UpdateUnreadNotificationsControllerTest extends EngineTestCase
{
    public function test_a_post_marks_every_unread_notification_of_the_actor_read(): void
    {
        $actor = $this->actor();
        $notifications = $this->domain(NotificationsStore::class);
        $notifications->create($actor, new CreateNotificationData('Task done', 'Task 7 is done.', $actor->getKey()));
        $notifications->create($actor, new CreateNotificationData('Plan done', 'Plan 2 is done.', $actor->getKey()));

        $this->from('/notifications')->post('/notifications/unread')->assertRedirect('/notifications');

        $this->assertDatabaseMissing('notifications', ['status' => 'unread']);
        $this->assertSame(0, Notification::query()->unreadFor($actor->getKey())->count());
    }
}
