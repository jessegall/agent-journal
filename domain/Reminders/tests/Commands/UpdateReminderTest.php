<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Events\ReminderUpdated;
use Domain\Reminders\Exceptions\ReminderRefused;
use Domain\Reminders\RemindersStore;
use Domain\Reminders\Resources\ReminderResource;

#[Tests(UpdateReminderCommand::class)]
final class UpdateReminderTest extends EngineTestCase
{
    private const string SAMPLE_CHECK_THE_RELEASE = 'Check the release notes';

    public function test_the_parts_given_change(): void
    {
        $reminder = $this->reminder();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateReminderCommand($this->actor()->getKey(), $reminder->id, new UpdateReminderData(title: self::SAMPLE_CHECK_THE_RELEASE)));

        $this->assertSame(self::SAMPLE_CHECK_THE_RELEASE, $updated->title);
        $this->assertRaised(ReminderUpdated::class);
    }

    public function test_an_ended_reminder_stays_ended(): void
    {
        $reminder = $this->reminder();
        $actor = $this->actor()->getKey();
        $this->dispatch(new UpdateReminderCommand($actor, $reminder->id, new UpdateReminderData(status: ReminderStatus::Done)));
        $moved = new UpdateReminderCommand($actor, $reminder->id, new UpdateReminderData(status: ReminderStatus::Waiting));

        $this->assertThrows(fn () => $this->dispatch($moved), ReminderRefused::class);
    }

    private function reminder(): ReminderResource
    {
        return $this->domain(RemindersStore::class)->create($this->actor(), new CreateReminderData('Check the release', CarbonImmutable::parse('2026-12-11T09:00:00+00:00')));
    }
}
