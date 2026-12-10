<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Commands;

use App\Deprecated\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Enums\ReminderStatus;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A user makes a reminder of their own with its title and due time, open until it is finished.
 */
#[TestsCommand(CreateReminderCommand::class)]
final class CreateReminderTest extends TestCase
{
    use RefreshHookDatabase;

    private const string DUE_AT = '2026-12-01T09:00:00+00:00';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_reminder_keeps_its_title_and_due_time_for_its_author_and_is_open(): void
    {
        $title = 'Read the review';
        $reminderId = $this->journal->run(new CreateReminderCommand($title, self::DUE_AT))->get()->id;

        $reminder = Reminder::query()->findOrFail($reminderId);

        $this->assertSame(
            [$title, ReminderStatus::Open, ActorReference::of($this->journal->ownerUser())->id],
            [$reminder->title, $reminder->status, $reminder->owningActor()->id],
        );

        $this->assertTrue(CarbonImmutable::parse(self::DUE_AT)->equalTo($reminder->due_at));
    }
}
