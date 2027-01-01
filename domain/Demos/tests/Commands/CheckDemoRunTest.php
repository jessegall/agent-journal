<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Commands\CheckDemoRun\CheckDemoRunCommand;
use Domain\Demos\Enums\DemoStep;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckDemoRunCommand::class)]
final class CheckDemoRunTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_a_starting_run_says_when_it_checks_the_app(): void
    {
        $demo = $this->demo();

        $this->dispatch(new CheckDemoRunCommand($demo->id, DemoRunData::new(1)));

        $this->assertSame(DemoStep::Checking, $this->kept($demo)->step);
    }
}
