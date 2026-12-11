<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Http\Controllers\UpdateNotificationStatusController;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsStore;

#[Tests(UpdateNotificationStatusController::class)]
final class UpdateNotificationStatusControllerTest extends EngineTestCase
{
    public function test_a_post_marks_the_notification_read_and_goes_back(): void
    {
        $actor = $this->actor();
        $data = new CreateNotificationData('Task done', 'Task 7 is done.', $actor->getKey());
        $notification = $this->domain(NotificationsStore::class)->create($actor, $data);

        $response = $this->from("/notifications/{$notification->id}")
            ->post("/notifications/{$notification->id}/status", ['status' => 'read']);

        $read = Notification::query()->findOrFail($notification->id)->asResource();
        $response->assertRedirect("/notifications/{$notification->id}")->assertInertiaFlash('notice', $read->statusNotice());
        $this->assertDatabaseHas('notifications', ['id' => $notification->id, 'status' => 'read']);
    }
}
