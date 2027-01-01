<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadyDemoRunCommand::class)]
final class ReadyDemoRunTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_a_late_answer_never_brings_a_stopped_demo_back(): void
    {
        $demo = $this->demo();

        $this->dispatch(new StopDemoCommand($demo->id));
        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new(1)));

        $this->assertSame(DemoState::Stopped, $this->kept($demo)->state);
    }

    public function test_a_demo_that_answers_before_a_visit_is_idle(): void
    {
        $demo = $this->demo();

        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new(1)));

        $this->assertSame(DemoState::Idle, $this->kept($demo)->state);
    }
}
