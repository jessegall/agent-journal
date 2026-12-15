<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Http\Pages\NotificationsIndexPage;
use Domain\Notifications\NotificationsApi;
use Domain\Notifications\Resources\NotificationResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(NotificationsIndexPage::class)]
final class NotificationsIndexPageTest extends EngineTestCase
{
    public function test_the_notifications_show_newest_number_first(): void
    {
        $this->notification();

        $newest = $this->notification();

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Notifications')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_landing_counts_the_unread_and_leaves_mark_all_as_read_to_the_header(): void
    {
        $this->notification();

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('notifications.actions.label'))
            ->where('landing.ways', [])
            ->where('landing.line', trans_choice('notifications.landing.line', 1, ['count' => 1])));
    }

    private function notification(): NotificationResource
    {
        $this->actor();

        return $this->domain(NotificationsApi::class)->create(CreateNotificationData::from([
            'title' => 'Task 12 is done',
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}
