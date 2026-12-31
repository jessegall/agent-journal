<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Support;

use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\MachineProgramGauge;
use Domain\Machines\Support\ProgramDownload;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachineProgramGauge::class)]
final class MachineProgramGaugeTest extends EngineTestCase
{
    public function test_it_is_over_only_while_the_shipped_release_is_refused(): void
    {
        $gauge = $this->app->make(MachineProgramGauge::class);
        $version = $this->app->make(ProgramDownload::class)->version();

        $this->assertEquals(0, $gauge->read()->get()->value);

        MachineProgram::startFetch($version);
        MachineProgram::refuse($version, 'seal');

        $reading = $gauge->read()->get();

        $this->assertEquals(1, $reading->value);
        $this->assertCount(1, $reading->causes);
    }
}
