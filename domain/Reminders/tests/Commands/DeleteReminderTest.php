<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Events\ReminderDeleted;
use Domain\Reminders\RemindersDomain;
use Domain\Reminders\Resources\ReminderResource;

#[Tests(DeleteReminderCommand::class)]
final class DeleteReminderTest extends EngineTestCase
{
    public function test_the_reminder_goes(): void
    {
        $reminder = $this->reminder();
        $this->recordEvents();

        $this->dispatch(new DeleteReminderCommand($this->actor()->getKey(), $reminder->id));

        $this->assertDatabaseCount('reminders', 0);
        $this->assertRaised(ReminderDeleted::class);
    }

    private function reminder(): ReminderResource
    {
        return $this->domain(RemindersDomain::class)->create($this->actor(), new CreateReminderData('Check the release', CarbonImmutable::parse('2026-12-11T09:00:00+00:00')));
    }
}
