<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Scheduling;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * Every job the providers schedule can be built, as one that cannot stops the scheduler before any job runs, every
 * scheduled Artisan command exists, and the reconciler of silent runs is among them.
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

    public function test_every_scheduled_artisan_command_exists(): void
    {
        $known = array_keys($this->app->make(Kernel::class)->all());
        $missing = array_filter(
            array_map($this->artisanNameOf(...), $this->app->make(Schedule::class)->events()),
            fn (string|null $name = null) => $name !== null && ! in_array($name, $known, true),
        );

        $this->assertSame([], array_values($missing));
    }

    /**
     * The Artisan command a scheduled job runs, or null for a closure or a job.
     */
    private function artisanNameOf(Event $event): string|null
    {
        $found = preg_match("#artisan'? +'?([a-z0-9:-]+)#", (string) $event->command, $match);

        return $found === 1 ? $match[1] : null;
    }
}
