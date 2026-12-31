<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use Domain\Notifications\Http\Pages\NotificationsIndexPage;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotificationsIndexPage::class)]
final class NotificationsIndexPageTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_the_notifications_show_newest_number_first(): void
    {
        $actor = $this->actor();

        $this->notificationFor($actor->actorId());

        $newest = $this->notificationFor($actor->actorId());

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('notifications/Index')
            ->where('frame.title', 'Notifications')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_landing_counts_the_unread_and_leaves_mark_all_as_read_to_the_menu(): void
    {
        $this->notificationFor($this->actor()->actorId());

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.secondary.0.label', __('notifications.actions.label'))
            ->where('landingCards', [])
            ->where('landing.line', trans_choice('notifications.landing.line', 1, ['count' => 1])));
    }

    public function test_another_actor_s_notification_is_not_listed_or_counted(): void
    {
        $this->actor();

        $other = $this->newActor();

        $this->notificationFor($other->actorId());

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->where('landing.line', trans_choice('notifications.landing.line', 0, ['count' => 0])));
    }
}
