<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Health\Enums\HealthMeasure;
use Domain\Terminals\Support\MachineSizeCache;
use Domain\Terminals\Support\TemporarySizeGauge;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TemporarySizeGauge::class)]
final class TemporarySizeGaugeTest extends EngineTestCase
{
    public function test_it_adds_up_what_each_machine_reported_last(): void
    {
        $gauge = $this->app->make(TemporarySizeGauge::class);
        $sizes = $this->app->make(MachineSizeCache::class);

        $this->assertTrue($gauge->read()->isEmpty());

        $sizes->record(HealthMeasure::TemporaryFiles, '01JACTORAAAAAAAAAAAAAAAAAA', 9 * 1024 ** 3);
        $sizes->record(HealthMeasure::TemporaryFiles, '01JACTORAAAAAAAAAAAAAAAAAA', 3 * 1024 ** 3);
        $sizes->record(HealthMeasure::TemporaryFiles, '01JACTORBBBBBBBBBBBBBBBBBB', 8 * 1024 ** 3);

        $reading = $gauge->read()->get();

        $this->assertSame(11.0 * 1024 ** 3, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['8 GB', '3 GB'], array_column($reading->causes, 'value'));
    }

    public function test_it_keeps_two_machine_reports_for_one_user_without_an_intervening_read(): void
    {
        $sizes = $this->app->make(MachineSizeCache::class);

        $sizes->record(HealthMeasure::TemporaryFiles, 'machine-one', 3 * 1024 ** 3);
        $sizes->record(HealthMeasure::TemporaryFiles, 'machine-two', 8 * 1024 ** 3);

        $this->assertSame([
            'machine-two' => 8 * 1024 ** 3,
            'machine-one' => 3 * 1024 ** 3,
        ], $sizes->allOf(HealthMeasure::TemporaryFiles));
    }
}
