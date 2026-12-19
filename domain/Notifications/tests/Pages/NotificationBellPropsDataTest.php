<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Http\Data\NotificationBellPropsData;
use Domain\Notifications\NotificationsApi;
use Domain\Notifications\Resources\NotificationResource;
use Inertia\Testing\AssertableInertia;

#[Tests(NotificationBellPropsData::class)]
final class NotificationBellPropsDataTest extends EngineTestCase
{
    public function test_every_page_carries_the_bell_and_the_unread_count_of_the_signed_in_actor(): void
    {
        $actor = $this->actor();

        $this->notificationFor($actor, $actor->getKey());
        $this->notificationFor($actor, $actor->getKey());

        $read = $this->notificationFor($actor, $actor->getKey());

        $this->dispatch(
            new UpdateNotificationCommand([$read->id], UpdateNotificationData::new(status: NotificationStatus::Read)),
        )[0];

        $this->notificationFor($actor, '01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unreadNotifications', 2)
            ->where('notificationBell.href', route('notifications.index', absolute: false))
            ->has('notificationBell.label')
            ->has('notificationBell.unreadLabel')
            ->has('recentNotificationItems', 3)
            ->where('recentNotificationItems.0.label', 'Task 12 is done'));
    }

    public function test_a_new_notification_raises_the_count_on_the_next_read(): void
    {
        $actor = $this->actor();

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unreadNotifications', 0));

        $this->notificationFor($actor, $actor->getKey());

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unreadNotifications', 1));
    }

    private function notificationFor(Actor $creator, string $recipient): NotificationResource
    {
        return $this->asActor(
            $creator,
            fn () => $this->domain(NotificationsApi::class)->create(
                title: 'Task 12 is done',
                text: 'The worker finished it.',
                recipient: $recipient,
            ),
        );
    }
}
