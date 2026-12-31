<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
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
            ->where('notificationBell.href', route('notifications.index', absolute: false))
            ->has('notificationBell.label')
            ->has('notificationBell.unreadLabel')
            ->has('recentNotificationItems', 3)
            ->where('recentNotificationItems.0.label', $read->title)
            ->where('recentNotificationItems.0.isUnread', false)
            ->where('recentNotificationItems.1.isUnread', true));
    }

    public function test_an_unread_notification_older_than_the_newest_stays_in_the_list_the_bell_counts(): void
    {
        $actor = $this->actor();

        $unread = $this->notificationFor($actor->actorId());

        for ($newer = 0; $newer < 8; $newer++) {
            $read = $this->notificationFor($actor->actorId());
            $data = UpdateNotificationData::new(status: NotificationStatus::Read);

            $this->dispatch(new UpdateNotificationCommand([$read->id], $data, $read->recipient));
        }

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('recentNotificationItems', 9)
            ->where('recentNotificationItems.8.key', $unread->id)
            ->where('recentNotificationItems.8.isUnread', true));
    }

    public function test_an_unread_item_carries_the_action_that_marks_it_read_when_opened(): void
    {
        $actor = $this->actor();

        $unread = $this->notificationFor($actor->actorId());
        $read = $this->notificationFor($actor->actorId());
        $data = UpdateNotificationData::new(status: NotificationStatus::Read);

        $this->dispatch(new UpdateNotificationCommand([$read->id], $data, $read->recipient));

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recentNotificationItems.0.key', $read->id)
            ->where('recentNotificationItems.0.openAction', null)
            ->where('recentNotificationItems.1.key', $unread->id)
            ->where('recentNotificationItems.1.openAction.method', 'post')
            ->where(
                'recentNotificationItems.1.openAction.href',
                ReaderActionAddress::of(UpdateNotificationCommand::class, $unread->id, [
                    'status' => NotificationStatus::Read->value,
                ]),
            ));
    }

    public function test_the_page_names_the_alerts_above_its_list(): void
    {
        $this->actor();

        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('notifications/Index')
            ->where('frame.topComponent.path', 'components/layout/NotificationAlerts'));
    }
}
