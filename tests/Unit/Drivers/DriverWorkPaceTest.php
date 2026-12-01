<?php

declare(strict_types=1);

namespace Tests\Unit\Drivers;

use App\Agents\Drivers\Work\DriverWork;
use App\Models\Hosts\HostProcess;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Support\Drivers\MockProcessDriver;

/**
 * A driver worker's pace: it takes as many wakes in a second as real work sends, and one more is a cycle feeding
 * itself, which it reports once in its whole life.
 */
final class DriverWorkPaceTest extends TestCase
{
    private const int SECOND = 1_000_000_000;

    public function test_a_worker_goes_over_its_pace_only_past_the_most_wakes_of_one_second(): void
    {
        $work = $this->work();
        $answers = [];

        for ($wake = 0; $wake <= DriverWork::WAKES_PER_SECOND_LIMIT; $wake++) {
            $answers[] = $work->isOverPaceAfterWake(self::SECOND + $wake);
        }

        $this->assertSame([false, true], [$answers[DriverWork::WAKES_PER_SECOND_LIMIT - 1], end($answers)]);
        $this->assertFalse($work->isOverPaceAfterWake(3 * self::SECOND));
    }

    public function test_the_pace_is_reported_once_for_the_worker(): void
    {
        $work = $this->work();

        $this->assertSame([true, false, false], [
            $work->shouldReportOverPace(),
            $work->shouldReportOverPace(),
            $work->shouldReportOverPace(),
        ]);
    }

    private function work(): DriverWork
    {
        return new DriverWork(
            'process-1',
            1,
            new MockProcessDriver(new HostProcess(), 1),
            CarbonImmutable::parse('2026-12-01 03:00:00'),
            [],
            0,
        );
    }
}
