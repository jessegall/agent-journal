<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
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
        $actor = $this->actor();

        $this->notification($actor);

        $newest = $this->notification($actor);

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Notifications')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_landing_counts_the_unread_and_leaves_mark_all_as_read_to_the_header(): void
    {
        $this->notification($this->actor());

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.label', __('notifications.actions.label'))
            ->where('landing.ways', [])
            ->where('landing.line', trans_choice('notifications.landing.line', 1, ['count' => 1])));
    }

    public function test_another_actor_s_notification_is_not_listed_or_counted(): void
    {
        $this->actor();

        $other = $this->newActor();

        $this->domain(NotificationsApi::class)->create(CreateNotificationData::from([
            'title' => 'Task 12 is done',
            'text' => 'The worker finished it.',
            'recipient' => $other->getKey(),
        ]));

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->where('landing.line', trans_choice('notifications.landing.line', 0, ['count' => 0])));
    }

    private function notification(Actor $actor): NotificationResource
    {
        return $this->domain(NotificationsApi::class)->create(CreateNotificationData::from([
            'title' => 'Task 12 is done',
            'text' => 'The worker finished it.',
            'recipient' => $actor->getKey(),
        ]));
    }
}
