<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Events\NotificationCreated;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateNotificationCommand::class)]
final class CreateNotificationTest extends EngineTestCase
{
    private const string SAMPLE_TASK_12_IS = 'Task 12 is done';

    public function test_a_notification_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateNotificationCommand(
                CreateNotificationData::new(
                    self::SAMPLE_TASK_12_IS,
                    'The worker finished it.',
                    '01JAAAAAAAAAAAAAAAAAAAAAAA',
                ),
            ),
        );

        $second = $this->dispatch(
            new CreateNotificationCommand(
                CreateNotificationData::new(
                    self::SAMPLE_TASK_12_IS,
                    'The worker finished it.',
                    '01JAAAAAAAAAAAAAAAAAAAAAAA',
                ),
            ),
        );

        $this->assertSame(self::SAMPLE_TASK_12_IS, $first->title);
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
