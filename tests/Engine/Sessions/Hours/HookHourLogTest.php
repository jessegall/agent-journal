<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions\Hours;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Hours\HookHourLog;
use App\Engine\Sessions\Hours\HookHourReader;
use App\Engine\Sessions\Hours\HookHourSum;
use App\Engine\Sessions\Hours\HookTiming;
use Carbon\CarbonImmutable;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HookHourLog::class)]
final class HookHourLogTest extends EngineTestCase
{
    public function test_the_hooks_of_an_hour_add_up_and_two_side_by_side_leave_no_gap(): void
    {
        // The second came while the first ran and was done before it.
        $this->add(cameAfterMs: 100, repliedMs: 50);
        $this->add(cameAfterMs: 0, repliedMs: 200, recordedMs: 40, afterMs: 10, lineMs: 7);
        $this->add(cameAfterMs: 500, repliedMs: 10, recordedMs: 30, isRefused: true);
        $this->add(cameAfterMs: 520, repliedMs: 6000, isSpoken: true);

        $sum = $this->sumOfNow();

        $this->assertSame(
            ['hooks' => 4, 'refused' => 1, 'spoken' => 1, 'beside' => 1, 'gaps' => 2, 'gaps_too_short' => 1],
            self::valuesOf($sum, ['hooks', 'refused', 'spoken', 'beside', 'gaps', 'gaps_too_short']),
        );

        $this->assertSame(
            ['replied_ms' => 6260, 'replied_max_ms' => 6000, 'recorded_ms' => 70, 'after_ms' => 10, 'gap_ms' => 310],
            self::valuesOf($sum, ['replied_ms', 'replied_max_ms', 'recorded_ms', 'after_ms', 'gap_ms']),
        );

        $this->assertSame(['lines' => 1, 'line_ms' => 7], self::valuesOf($sum, ['lines', 'line_ms']));

        $this->assertSame(
            ['replied_25' => 1, 'replied_100' => 1, 'replied_250' => 1, 'replied_more' => 1],
            self::valuesOf($sum, ['replied_25', 'replied_100', 'replied_250', 'replied_more']),
        );

        $this->assertSame(['gap_25' => 1, 'gap_500' => 1], self::valuesOf($sum, ['gap_25', 'gap_500']));
        $this->assertSame(['<100', '>5000'], [$sum->stepAt('replied', 0.5)->get(), $sum->stepAt('replied', 0.95)->get()]);
    }

    public function test_the_wait_at_the_door_counts_only_the_hooks_of_which_it_is_known(): void
    {
        $this->add(cameAfterMs: 0, repliedMs: 10, doorMs: new Some(0));
        $this->add(cameAfterMs: 100, repliedMs: 10, doorMs: new Some(340));
        $this->add(cameAfterMs: 200, repliedMs: 10);

        $sum = $this->sumOfNow();

        $this->assertSame(
            ['hooks' => 3, 'doors' => 2, 'door_ms' => 340, 'door_max_ms' => 340, 'door_10' => 1, 'door_500' => 1],
            self::valuesOf($sum, ['hooks', 'doors', 'door_ms', 'door_max_ms', 'door_10', 'door_500']),
        );
    }

    public function test_the_first_hook_of_an_agent_has_no_gap_and_another_agent_gives_it_none(): void
    {
        $this->add(cameAfterMs: 0, repliedMs: 10);
        $this->add(cameAfterMs: 50, repliedMs: 10, actorId: 'another-agent');

        $this->assertSame(['gaps' => 0, 'beside' => 0], self::valuesOf($this->sumOfNow(), ['gaps', 'beside']));
    }

    public function test_an_hour_is_kept_for_thirty_days(): void
    {
        $this->add(cameAfterMs: 0, repliedMs: 10);

        $from = CarbonImmutable::now()->startOfHour();
        $reader = $this->app->make(HookHourReader::class);

        $this->travel(29)->days();
        $this->app->make(HookHourLog::class)->deleteOld();
        $this->assertCount(1, $reader->sumsBetween($from, $from->addHour()));

        $this->travel(2)->days();
        $this->app->make(HookHourLog::class)->deleteOld();
        $this->assertSame([], $reader->sumsBetween($from, $from->addHour()));
    }

    public function test_the_command_prints_a_line_for_each_sort_of_hook(): void
    {
        $this->add(cameAfterMs: 0, repliedMs: 40);

        $this->artisan('journal:show-hook-times', ['--until' => CarbonImmutable::now()->addHour()->toDateTimeString()])
            ->expectsOutputToContain('PostToolUse')
            ->assertSuccessful();
    }

    /**
     * Adds a hook that came so long after the start of the hour.
     *
     * @param  int  $cameAfterMs
     * @param  int  $repliedMs
     * @param  int  $recordedMs
     * @param  int  $afterMs
     * @param  int  $lineMs
     * @param  bool  $isRefused
     * @param  bool  $isSpoken
     * @param  string  $actorId
     * @param  Option<int>  $doorMs
     */
    private function add(
        int $cameAfterMs,
        int $repliedMs,
        int $recordedMs = 0,
        int $afterMs = 0,
        int $lineMs = 0,
        bool $isRefused = false,
        bool $isSpoken = false,
        string $actorId = 'agent',
        Option $doorMs = new None(),
    ): void {
        $cameAt = CarbonImmutable::now()->startOfHour()->getTimestamp() + $cameAfterMs / 1000;

        $this->app->make(HookHourLog::class)->add([new HookTiming(
            actorId: $actorId,
            driver: 'claude.print',
            hookType: 'PostToolUse',
            toolType: 'shell',
            isRefused: $isRefused,
            isSpoken: $isSpoken,
            cameAt: $cameAt,
            repliedAt: $cameAt + $repliedMs / 1000,
            walkedMs: 5,
            recordedMs: $recordedMs,
            afterMs: $afterMs,
            lineMs: $lineMs === 0 ? new None() : new Some($lineMs),
            doorMs: $doorMs,
        )]);
    }

    /**
     * The one sort of hook of this hour.
     */
    private function sumOfNow(): HookHourSum
    {
        $from = CarbonImmutable::now()->startOfHour();
        $sums = $this->app->make(HookHourReader::class)->sumsBetween($from, $from->addHour());

        $this->assertCount(1, $sums);

        return $sums[0];
    }

    /**
     * The values of the columns, by their names.
     *
     * @param  HookHourSum  $sum
     * @param  list<string>  $columns
     * @return array<string, int>
     */
    private static function valuesOf(HookHourSum $sum, array $columns): array
    {
        return array_combine($columns, array_map($sum->valueOf(...), $columns));
    }
}
