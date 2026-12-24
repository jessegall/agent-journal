<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\ProcessorGauge;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;
use Tests\Support\WritesUpdaterReports;

#[EngineTest(ProcessorGauge::class)]
final class ProcessorGaugeTest extends EngineTestCase
{
    use WritesMachineFiles;
    use WritesUpdaterReports;

    public function test_it_reads_how_busy_the_processors_were_since_the_reading_before(): void
    {
        $this->writeMachine(16, 8, 4);

        $this->writeServices([
            'agent-docker' => ['280.00%', '6GiB'],
            'app' => ['40.00%', '512MiB'],
        ]);

        $this->writeTimes(busy: 100, idle: 100);

        $gauge = $this->app->make(ProcessorGauge::class);

        $this->assertTrue($gauge->read()->isEmpty());

        $this->writeTimes(busy: 195, idle: 105);

        $reading = $gauge->read()->get();

        $this->assertSame(95.0, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['70%', '10%'], array_column($reading->causes, 'value'));
        $this->assertSame(80.0, $reading->journalShare->get());
    }

    /**
     * Writes how long the processors of the machine were busy and idle since it started.
     */
    private function writeTimes(int $busy, int $idle): void
    {
        File::put(config('journal.machine_folder').'/stat', "cpu  {$busy} 0 0 {$idle} 0 0 0 0 0 0\n");
    }
}
