<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Routes;

use Closure;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateUnreadNotificationsController::class)]
final class UpdateUnreadNotificationsControllerTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_a_post_marks_every_unread_notification_of_the_actor_read(): void
    {
        $actor = $this->actor();

        $this->notificationFor($actor->actorId());
        $this->notificationFor($actor->actorId());

        $this->from('/notifications')->post('/notifications/unread')->assertRedirect('/notifications');

        $this->assertDatabaseMissing('notifications', ['status' => 'unread']);
        $this->assertSame(0, Notification::query()->unreadFor($actor->actorId())->count());
    }

    public function test_a_post_leaves_the_notifications_of_others_and_every_field_it_does_not_change(): void
    {
        $actor = $this->actor();
        $viewed = $this->notificationFor($actor->actorId());
        $other = $this->notificationFor($this->newActor()->actorId());

        $values = [
            'mailbox' => $other->recipient,
            'recipient' => $other->recipient,
            'title' => 'Another title',
        ];

        $this->post('/notifications/unread', $values)->assertRedirect();
        $this->post('/notifications/unread')->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'id' => $viewed->id,
            'recipient' => $actor->actorId(),
            'title' => $viewed->title,
            'status' => NotificationStatus::Read->value,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $other->id,
            'status' => NotificationStatus::Unread->value,
        ]);
    }

    public function test_a_notification_that_comes_in_after_the_choice_stays_unread(): void
    {
        $mailbox = $this->actor()->actorId();

        $this->notificationFor($mailbox);
        $this->onceChosen(fn () => $this->notificationFor($mailbox));

        $this->post('/notifications/unread')->assertRedirect();

        $this->assertSame(1, Notification::query()->unreadFor($mailbox)->count());
    }

    #[WritesRecords('a change right between two steps of one request')]
    public function test_nothing_is_marked_when_one_moved_to_another_receiver_after_the_choice(): void
    {
        $mailbox = $this->actor()->actorId();
        $moved = $this->notificationFor($mailbox);
        $receiver = $this->newActor()->actorId();

        $this->notificationFor($mailbox);

        $this->onceChosen(
            static fn () => Notification::query()->whereKey($moved->id)->update(['recipient' => $receiver]),
        );

        $this->withExceptionHandling()->post('/notifications/unread')->assertNotFound();

        $this->assertDatabaseMissing('notifications', ['status' => NotificationStatus::Read->value]);
    }

    /**
     * Does the work once, right after the unread notifications were chosen.
     */
    private function onceChosen(Closure $work): void
    {
        $isDone = false;

        DB::listen(static function (QueryExecuted $query) use (&$isDone, $work): void {
            if ($isDone || ! str_starts_with($query->sql, 'select "id" from "notifications"')) {
                return;
            }

            $isDone = true;

            $work();
        });
    }
}
