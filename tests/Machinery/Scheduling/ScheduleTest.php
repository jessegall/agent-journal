<?php

declare(strict_types=1);

namespace Tests\Machinery\Scheduling;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * Every job the providers schedule can be built, as one that cannot stops the scheduler before any job runs, and the
 * reconciler of silent runs is among them.
 */
#[TestsMachinery(Schedule::class)]
final class ScheduleTest extends TestCase
{
    public function test_every_scheduled_job_builds_and_silent_runs_are_reconciled_every_minute(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $events = $this->app->make(Schedule::class)->events();
        $reconcile = array_filter($events, fn (Event $event) => str_contains((string) $event->command, 'process:reconcile'));

        $this->assertCount(1, $reconcile);
        // Every minute: each field of the cron expression is a star.
        $this->assertSame(['*'], array_values(array_unique(explode(' ', array_values($reconcile)[0]->expression))));
    }
}
