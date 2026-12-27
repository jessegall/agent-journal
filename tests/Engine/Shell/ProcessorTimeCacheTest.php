<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\ProcessorTimeCache;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessorTimeCache::class)]
final class ProcessorTimeCacheTest extends EngineTestCase
{
    public function test_a_rising_time_is_work_a_still_one_is_not_and_an_old_or_single_reading_is_unknown(): void
    {
        $times = $this->app->make(ProcessorTimeCache::class);

        $times->record('actor', ['busy' => 1.0, 'stuck' => 4.0]);
        $this->assertSame(ProcessorUse::Unknown, $times->useOf('actor', ['busy']));

        $this->travel(1)->minutes();
        $times->record('actor', ['busy' => 1.5, 'stuck' => 4.0, 'new' => 9.0]);

        $this->assertSame(ProcessorUse::Working, $times->useOf('actor', ['busy']));
        $this->assertSame(ProcessorUse::Idle, $times->useOf('actor', ['stuck']));
        $this->assertSame(ProcessorUse::Working, $times->useOf('actor', ['stuck', 'busy']));
        $this->assertSame(ProcessorUse::Unknown, $times->useOf('actor', ['new']));
        $this->assertSame(ProcessorUse::Unknown, $times->useOf('another-actor', ['busy']));

        $this->travel(4)->minutes();
        $this->assertSame(ProcessorUse::Unknown, $times->useOf('actor', ['busy']));

        $times->record('actor', ['busy' => 1.5]);
        $this->assertSame(ProcessorUse::Unknown, $times->useOf('actor', ['busy']));
    }

    public function test_a_command_is_idle_since_its_last_use_but_for_the_little_a_waiting_program_needs(): void
    {
        $times = $this->app->make(ProcessorTimeCache::class);
        $start = now()->getTimestamp();

        foreach ([1.0, 1.5, 1.53, 1.56] as $seconds) {
            $times->record('actor', ['command' => $seconds]);
            $this->travel(1)->minutes();
        }

        $this->assertSame($start + 60, $times->idleSince('actor', 'command')->get());

        $times->record('actor', ['command' => 0.2]);
        $this->assertSame($start + 240, $times->idleSince('actor', 'command')->get());
    }

    public function test_nothing_is_known_after_a_gap_such_as_of_a_closed_laptop(): void
    {
        $times = $this->app->make(ProcessorTimeCache::class);

        $times->record('actor', ['command' => 1.0]);
        $this->travel(2)->minutes();

        $this->assertTrue($times->idleSince('actor', 'command')->isEmpty());

        $times->record('actor', ['command' => 1.0]);
        $this->assertSame(now()->getTimestamp(), $times->idleSince('actor', 'command')->get());
    }
}
