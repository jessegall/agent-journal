<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Gauges\ServiceMemoryGauge;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers the single Health reading derived from the last installed memory report.
 */
#[TestSubject(ServiceMemoryGauge::class)]
final class ServiceMemoryGaugeTest extends EngineTestCase
{
    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/service-memory-health-'.Str::random(8);
        File::ensureDirectoryExists("{$this->folder}/reports");
        config(['journal.updates.folder' => $this->folder]);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_it_groups_services_over_the_memory_threshold_into_one_reading(): void
    {
        $report = [
            'overLimit' => [
                [
                    'service' => 'background',
                    'role' => 'Hook workers',
                    'idleBytes' => 498073600,
                    'peakBytes' => 508559360,
                    'limitBytes' => 536870912,
                ],
                [
                    'service' => 'long',
                    'role' => 'Transfers',
                    'peakBytes' => 1050000000,
                    'limitBytes' => 1073741824,
                ],
            ],
        ];
        File::put("{$this->folder}/reports/service-memory.json", (string) json_encode($report));
        $reading = $this->app->make(ServiceMemoryGauge::class)->read()->get();

        $this->assertSame(HealthMeasure::ServiceMemory, $reading->measure);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(2.0, $reading->value);
        $this->assertSame('background', $reading->causes[0]->name);
        $this->assertCount(3, $reading->causes[0]->facts);
        $this->assertCount(2, $reading->causes[1]->facts);
    }

    public function test_it_gives_no_alert_without_an_over_limit_service(): void
    {
        $gauge = $this->app->make(ServiceMemoryGauge::class);
        $this->assertTrue($gauge->read()->isEmpty());

        File::put("{$this->folder}/reports/service-memory.json", '{"overLimit":[]}');

        $this->assertFalse($gauge->read()->get()->isOverLimit());
    }
}
