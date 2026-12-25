<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Support\TemporarySizeCache;
use Domain\Terminals\Support\TemporarySizeGauge;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TemporarySizeGauge::class)]
final class TemporarySizeGaugeTest extends EngineTestCase
{
    public function test_it_adds_up_what_each_computer_reported_last(): void
    {
        $gauge = $this->app->make(TemporarySizeGauge::class);
        $sizes = $this->app->make(TemporarySizeCache::class);

        $this->assertTrue($gauge->read()->isEmpty());

        $sizes->record('01JACTORAAAAAAAAAAAAAAAAAA', 9 * 1024 ** 3);
        $sizes->record('01JACTORAAAAAAAAAAAAAAAAAA', 3 * 1024 ** 3);
        $sizes->record('01JACTORBBBBBBBBBBBBBBBBBB', 8 * 1024 ** 3);

        $reading = $gauge->read()->get();

        $this->assertSame(11.0 * 1024 ** 3, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame(['8 GB', '3 GB'], array_column($reading->causes, 'value'));
    }
}
