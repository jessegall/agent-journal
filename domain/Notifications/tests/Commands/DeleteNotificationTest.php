<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use App\Http\Actions\ReaderActionAddress;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Events\NotificationDeleted;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteNotificationCommand::class)]
final class DeleteNotificationTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotifications;

    public function test_the_notification_goes(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->recordEvents();

        $this->dispatch(new DeleteNotificationCommand($notification->id));

        $this->assertDatabaseCount('notifications', 0);
        $this->assertRaised(NotificationDeleted::class);
    }

    public function test_an_agent_deletes_no_notification_of_somebody_else(): void
    {
        $this->actor();

        $moved = $this->notificationFor($this->newActor()->actorId());

        $this->recordEvents();

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch(new DeleteNotificationCommand($moved->id))),
            RecordMissing::class,
        );

        $this->assertDatabaseHas('notifications', ['id' => $moved->id]);
        $this->assertNotRaised(NotificationDeleted::class);
    }

    public function test_the_recipient_deletes_the_notification(): void
    {
        $viewed = $this->notificationFor($this->actor()->actorId());

        $this->post(ReaderActionAddress::of(DeleteNotificationCommand::class, $viewed->id))->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $viewed->id]);
    }

    public function test_a_user_deletes_a_notification_of_somebody_else(): void
    {
        $this->actor();

        $hidden = $this->notificationFor($this->newActor()->actorId());

        $this->post(ReaderActionAddress::of(DeleteNotificationCommand::class, $hidden->id))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('notifications', ['id' => $hidden->id]);
    }
}
