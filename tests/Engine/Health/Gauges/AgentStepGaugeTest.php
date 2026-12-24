<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\AgentStepGauge;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(AgentStepGauge::class)]
final class AgentStepGaugeTest extends EngineTestCase
{
    public function test_it_reads_the_middle_time_of_the_steps_of_agents(): void
    {
        $this->serve('/hooks/claude', 1000, 2000, 3000, 4000, 5000);
        $this->serve('/hooks/journal/work', 9000, 9000, 9000, 9000, 9000);
        $this->serve('/tasks', 9000, 9000, 9000, 9000, 9000);

        $reading = $this->app->make(AgentStepGauge::class)->read()->get();

        $this->assertSame(3.0, $reading->value);
        $this->assertSame(['/hooks/claude'], array_column($reading->causes, 'name'));
    }

    /**
     * Records the requests to the address, each with how long it took.
     */
    private function serve(string $path, int ...$durations): void
    {
        foreach ($durations as $duration) {
            $this->dispatch(new RecordServedRequestCommand(RecordServedRequestData::new('GET', $path, 200, $duration)));
        }
    }
}
