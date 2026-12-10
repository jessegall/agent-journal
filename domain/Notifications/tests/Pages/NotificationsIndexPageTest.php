<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Http\Pages\NotificationsIndexPage;
use Domain\Notifications\NotificationsDomain;
use Domain\Notifications\Resources\NotificationResource;
use Inertia\Testing\AssertableInertia;

#[Tests(NotificationsIndexPage::class)]
final class NotificationsIndexPageTest extends EngineTestCase
{
    public function test_the_notifications_show_newest_number_first(): void
    {
        $this->notification();
        $newest = $this->notification();

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('notifications/Index')
            ->where('frame.title', 'Notifications')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function notification(): NotificationResource
    {
        return $this->domain(NotificationsDomain::class)->create($this->actor(), new CreateNotificationData('Task 12 is done', 'The worker finished it.', '01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}
