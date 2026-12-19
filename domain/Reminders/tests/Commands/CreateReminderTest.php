<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Events\ReminderCreated;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateReminderCommand::class)]
final class CreateReminderTest extends EngineTestCase
{
    private const string SAMPLE_VALIDATE_THE_RELEASE = 'Check the release';

    public function test_a_reminder_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateReminderCommand(
                CreateReminderData::new(
                    self::SAMPLE_VALIDATE_THE_RELEASE,
                    CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
                ),
            ),
        );

        $second = $this->dispatch(
            new CreateReminderCommand(
                CreateReminderData::new(
                    self::SAMPLE_VALIDATE_THE_RELEASE,
                    CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
                ),
            ),
        );

        $this->assertSame(self::SAMPLE_VALIDATE_THE_RELEASE, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(ReminderCreated::class, fn (ReminderCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new CreateReminderCommand(
            CreateReminderData::new('  ', CarbonImmutable::parse('2026-12-11T09:00:00+00:00')),
        )), ValidationException::class);

        $this->assertDatabaseCount('reminders', 0);
    }
}
