<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Events\NotificationCreated;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateNotificationCommand::class)]
final class CreateNotificationTest extends EngineTestCase
{
    private const string TITLE = 'Task 12 is done';

    public function test_a_notification_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateNotificationCommand(
                CreateNotificationData::new(
                    self::TITLE,
                    'The worker finished it.',
                    '01JAAAAAAAAAAAAAAAAAAAAAAA',
                ),
            ),
        );

        $second = $this->dispatch(
            new CreateNotificationCommand(
                CreateNotificationData::new(
                    self::TITLE,
                    'The worker finished it.',
                    '01JAAAAAAAAAAAAAAAAAAAAAAA',
                ),
            ),
        );

        $this->assertSame(self::TITLE, $first->title);
        $this->assertSame($first->number + 1, $second->number);

        $this->assertRaised(
            NotificationCreated::class,
            fn (NotificationCreated $event) => $event->number === $second->number,
        );
    }

    public function test_a_blank_title_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new CreateNotificationCommand(
            CreateNotificationData::new('  ', 'The worker finished it.', '01JAAAAAAAAAAAAAAAAAAAAAAA'),
        )), ValidationException::class);

        $this->assertDatabaseCount('notifications', 0);
    }
}
