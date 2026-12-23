<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\ProcessorTimeCache;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ProcessorTimeCache::class)]
final class ProcessorTimeCacheTest extends EngineTestCase
{
    public function test_a_rising_time_is_work_a_still_one_is_not_and_an_old_or_single_reading_tells_nothing(): void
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
        $this->assertSame(ProcessorUse::Idle, $times->useOf('actor', ['busy']));
    }
}
