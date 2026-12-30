<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Gauges\StoppedServiceGauge;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(StoppedServiceGauge::class)]
final class StoppedServiceGaugeTest extends EngineTestCase
{
    use WritesUpdaterReports;

    #[TestWith(['down', 'memory', 'core.engine.health.cause.out_of_memory'])]
    #[TestWith(['down', 'disk', 'core.engine.health.cause.disk_full'])]
    #[TestWith(['gave-up', 'exit', 'core.engine.health.cause.exit_code'])]
    public function test_a_service_that_stands_still_is_a_fault_with_its_reason(string $outcome, string $cause, string $text): void
    {
        $this->report("agent-docker\t{$outcome}\t{$cause}\t137\t1800000000\n");

        $reading = $this->reading();

        $this->assertTrue($reading->isOverLimit());
        $this->assertSame('agent-docker', $reading->causes[0]->name);
        $this->assertSame(__($text, ['code' => 137]), $reading->causes[0]->value);
    }

    public function test_a_service_that_came_back_is_no_fault(): void
    {
        $this->report("agent-docker\tback\tmemory\t137\t1800000000\n");

        $this->assertFalse($this->reading()->isOverLimit());
    }

    public function test_nothing_is_read_where_no_updater_reports(): void
    {
        $this->assertTrue($this->app->make(StoppedServiceGauge::class)->read()->isEmpty());
    }

    private function report(string $lines): void
    {
        $this->writeServices(['app' => ['1.00%', '64MiB']]);
        $this->writeReport('stopped-services', $lines);
    }

    private function reading(): HealthReading
    {
        return $this->app->make(StoppedServiceGauge::class)->read()->get();
    }
}
