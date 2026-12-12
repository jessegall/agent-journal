<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Events\NotificationCreated;
use Domain\Notifications\Exceptions\NotificationRefused;

#[Tests(CreateNotificationCommand::class)]
final class CreateNotificationTest extends EngineTestCase
{
    private const string SAMPLE_TASK_12_IS = 'Task 12 is done';

    public function test_a_notification_gets_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateNotificationCommand($authenticatedActorId, CreateNotificationData::from([
            'title' => self::SAMPLE_TASK_12_IS,
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ])));

        $second = $this->dispatch(new CreateNotificationCommand($authenticatedActorId, CreateNotificationData::from([
            'title' => self::SAMPLE_TASK_12_IS,
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ])));

        $this->assertSame(self::SAMPLE_TASK_12_IS, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(NotificationCreated::class, fn (NotificationCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $command = new CreateNotificationCommand($this->actor()->getKey(), CreateNotificationData::from([
            'title' => '  ',
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), NotificationRefused::class);
        $this->assertDatabaseCount('notifications', 0);
    }
}
