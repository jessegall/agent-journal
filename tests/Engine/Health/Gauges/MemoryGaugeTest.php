<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Gauges\MemoryGauge;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(MemoryGauge::class)]
final class MemoryGaugeTest extends EngineTestCase
{
    use WritesMachineFiles;
    use WritesUpdaterReports;

    public function test_it_reads_the_memory_in_use_with_the_containers_that_take_most(): void
    {
        $this->writeMachine(16, 1);

        $this->writeServices([
            'agent-docker' => ['12.00%', '6GiB'],
            'app' => ['2.00%', '512MiB'],
            'web' => ['0.10%', '9MiB'],
        ]);

        $reading = $this->reading();

        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(15.0 * 1024 ** 3, $reading->value);
        $this->assertSame(16.0 * 1024 ** 3, $reading->total->get());
        $this->assertSame(['6 GB', '0.5 GB'], array_column($reading->causes, 'value'));
        $this->assertSame('journal-fake-agent-docker-1', $reading->causes[0]->facts[0]->value);
    }

    public function test_it_reads_the_memory_also_where_no_updater_reports(): void
    {
        $this->writeMachine(16, 8);

        $reading = $this->reading();

        $this->assertFalse($reading->isOverLimit());
        $this->assertSame([], $reading->causes);
        $this->assertTrue($reading->journalShare->isEmpty());
    }

    public function test_a_system_that_does_not_say_its_memory_gives_nothing(): void
    {
        config(['journal.machine_folder' => '/nowhere']);

        $this->assertTrue($this->app->make(MemoryGauge::class)->read()->isEmpty());
    }

    /**
     * What the gauge reads now.
     */
    private function reading(): HealthReading
    {
        return $this->app->make(MemoryGauge::class)->read()->get();
    }
}
