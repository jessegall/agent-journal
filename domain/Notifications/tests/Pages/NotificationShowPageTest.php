<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\NotificationsStore;
use Domain\Notifications\Resources\NotificationResource;
use Inertia\Testing\AssertableInertia;

#[Tests(NotificationShowPage::class)]
final class NotificationShowPageTest extends EngineTestCase
{
    public function test_the_notification_shows_beside_the_list(): void
    {
        $notification = $this->notification();

        $this->get("/notifications/{$notification->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('notifications/Index')
            ->where('selectedKey', $notification->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.subtitle', 'Task 12 is done')
            ->where('reader.body', 'The worker finished it.'));
    }

    public function test_an_unknown_notification_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/notifications/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function notification(): NotificationResource
    {
        return $this->domain(NotificationsStore::class)->create($this->actor(), new CreateNotificationData('Task 12 is done', 'The worker finished it.', '01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}
