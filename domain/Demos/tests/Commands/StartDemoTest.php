<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\StartDemo\StartDemoCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Enums\DemoStartCause;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartDemoCommand::class)]
final class StartDemoTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_a_visit_wakes_a_quiet_demo_and_never_one_stopped_by_hand(): void
    {
        $demo = $this->demo();

        $this->dispatch(new StopDemoCommand($demo->id, DemoStopReason::Quiet));
        $this->dispatch(new StartDemoCommand($demo->id, DemoStartCause::Visit));

        $this->assertSame([DemoState::Starting, 2], [$this->kept($demo)->state, $this->kept($demo)->run_number]);

        $this->dispatch(new StopDemoCommand($demo->id));
        $this->dispatch(new StartDemoCommand($demo->id, DemoStartCause::Visit));

        $this->assertSame(DemoState::Stopped, $this->kept($demo)->state);

        $this->dispatch(new StartDemoCommand($demo->id, DemoStartCause::Manager));

        $this->assertSame([DemoState::Starting, 3], [$this->kept($demo)->state, $this->kept($demo)->run_number]);
    }
}
