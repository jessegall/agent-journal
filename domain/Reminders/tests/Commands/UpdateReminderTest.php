<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Events\ReminderUpdated;
use Domain\Reminders\Exceptions\ReminderRefused;
use Domain\Reminders\Resources\ReminderResource;

#[CommandTest(UpdateReminderCommand::class)]
final class UpdateReminderTest extends EngineTestCase
{
    private const string SAMPLE_VALIDATE_THE_RELEASE = 'Check the release notes';

    public function test_the_segments_given_change(): void
    {
        $reminder = $this->reminder();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateReminderCommand(
                $reminder->id,
                UpdateReminderData::new(self::SAMPLE_VALIDATE_THE_RELEASE),
            ),
        );

        $this->assertSame(self::SAMPLE_VALIDATE_THE_RELEASE, $updated->title);
        $this->assertRaised(ReminderUpdated::class);
    }

    public function test_an_ended_reminder_stays_ended(): void
    {
        $reminder = $this->reminder();
        $actor = $this->actor()->actorId();

        $this->dispatch(
            new UpdateReminderCommand($reminder->id, UpdateReminderData::fromReminderStatus(ReminderStatus::Done)),
        );

        $moved = new UpdateReminderCommand(
            $reminder->id,
            UpdateReminderData::fromReminderStatus(ReminderStatus::Waiting),
        );

        $this->assertThrows(fn () => $this->dispatch($moved), ReminderRefused::class);
    }

    private function reminder(): ReminderResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateReminderCommand(
                CreateReminderData::new(
                    title: 'Check the release',
                    dueAt: CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
                ),
            ),
        );
    }
}
