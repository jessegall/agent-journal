<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\TerminalHookGauge;
use App\Engine\Health\TerminalRequestCounter;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalHookGauge::class)]
final class TerminalHookGaugeTest extends EngineTestCase
{
    public function test_it_reads_how_long_a_terminal_waited_in_the_last_whole_minute(): void
    {
        $this->travelTo('2026-12-24 01:00:10');

        $counter = $this->app->make(TerminalRequestCounter::class);

        $counter->countTime(500);
        $counter->countTime(2500);

        $this->travel(1)->minutes();

        $counter->countTime(9000);

        $reading = $this->app->make(TerminalHookGauge::class)->read()->get();

        $this->assertSame(1.5, $reading->value);
        $this->assertTrue($reading->isOverLimit());
    }
}
