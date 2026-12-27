<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Gauges\DatabaseSizeGauge;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DatabaseSizeGauge::class)]
final class DatabaseSizeGaugeTest extends EngineTestCase
{
    public function test_it_reads_what_the_database_takes(): void
    {
        $reading = $this->app->make(DatabaseSizeGauge::class)->read()->get();

        $this->assertSame(HealthMeasure::Database, $reading->measure);
        $this->assertGreaterThan(1024 ** 2, $reading->value);
        $this->assertFalse($reading->isOverLimit());
    }
}
