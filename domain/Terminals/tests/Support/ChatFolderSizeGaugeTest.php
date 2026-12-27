<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Health\Enums\HealthMeasure;
use Domain\Terminals\Support\ChatFolderSizeGauge;
use Domain\Terminals\Support\MachineSizeCache;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatFolderSizeGauge::class)]
final class ChatFolderSizeGaugeTest extends EngineTestCase
{
    public function test_it_adds_up_the_projects_that_reported_in_the_last_day(): void
    {
        $gauge = $this->app->make(ChatFolderSizeGauge::class);
        $sizes = $this->app->make(MachineSizeCache::class);

        $this->assertTrue($gauge->read()->isEmpty());

        $sizes->record(HealthMeasure::ChatFolders, '/home/ada/gone', 50 * 1024 ** 3);
        $this->travel(20)->hours();
        $sizes->record(HealthMeasure::ChatFolders, '/home/ada/site', 2 * 1024 ** 3);

        $this->assertTrue($gauge->read()->get()->isOverLimit());

        $this->travel(5)->hours();
        $sizes->record(HealthMeasure::ChatFolders, '/home/ada/shop', 3 * 1024 ** 3);

        $reading = $gauge->read()->get();

        $this->assertSame(HealthMeasure::ChatFolders, $reading->measure);
        $this->assertSame(5.0 * 1024 ** 3, $reading->value);
        $this->assertFalse($reading->isOverLimit());
        $this->assertSame(['shop', 'site'], array_column($reading->causes, 'name'));
    }
}
