<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Events\ReminderCreated;
use Domain\Reminders\Exceptions\ReminderRefused;

#[Tests(CreateReminderCommand::class)]
final class CreateReminderTest extends EngineTestCase
{
    private const string SAMPLE_VALIDATE_THE_RELEASE = 'Check the release';

    public function test_a_reminder_gets_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateReminderCommand($authenticatedActorId, CreateReminderData::from([
            'title' => self::SAMPLE_VALIDATE_THE_RELEASE,
            'dueAt' => CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
        ])));

        $second = $this->dispatch(new CreateReminderCommand($authenticatedActorId, CreateReminderData::from([
            'title' => self::SAMPLE_VALIDATE_THE_RELEASE,
            'dueAt' => CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
        ])));

        $this->assertSame(self::SAMPLE_VALIDATE_THE_RELEASE, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(ReminderCreated::class, fn (ReminderCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $command = new CreateReminderCommand($this->actor()->getKey(), CreateReminderData::from([
            'title' => '  ',
            'dueAt' => CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ReminderRefused::class);
        $this->assertDatabaseCount('reminders', 0);
    }
}
