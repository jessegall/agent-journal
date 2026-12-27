<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Http\Data\NotificationBellPropsData;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotificationBellPropsData::class)]
final class NotificationBellPropsDataTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_every_page_carries_the_bell_and_the_unread_count_of_the_signed_in_actor(): void
    {
        $actor = $this->actor();

        $this->notificationFor($actor->actorId());
        $this->notificationFor($actor->actorId());

        $read = $this->notificationFor($actor->actorId());

        $this->dispatch(
            new UpdateNotificationCommand(
                [$read->id],
                UpdateNotificationData::new(status: NotificationStatus::Read),
                $read->recipient,
            ),
        )[0];

        $this->notificationFor('01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unreadNotifications', 2)
            ->where('notificationBell.href', route('notifications.index', absolute: false))
            ->has('notificationBell.label')
            ->has('notificationBell.unreadLabel')
            ->has('recentNotificationItems', 3)
            ->where('recentNotificationItems.0.label', $read->title));
    }

    public function test_a_new_notification_raises_the_count_on_the_next_read(): void
    {
        $actor = $this->actor();

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unreadNotifications', 0));

        $this->notificationFor($actor->actorId());

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unreadNotifications', 1));
    }
}
