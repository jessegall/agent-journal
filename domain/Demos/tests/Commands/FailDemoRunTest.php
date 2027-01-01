<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\FailDemoRun\FailDemoRunCommand;
use Domain\Demos\Data\DemoFailureData;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailDemoRunCommand::class)]
final class FailDemoRunTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_a_failed_run_keeps_why(): void
    {
        $demo = $this->demo();

        $this->dispatch(new FailDemoRunCommand($demo->id, DemoFailureData::new(1, DemoFailure::AppExited)));

        $this->assertSame(DemoState::Failed, $this->kept($demo)->state);
        $this->assertSame(DemoFailure::AppExited, $this->kept($demo)->failure);
    }
}
