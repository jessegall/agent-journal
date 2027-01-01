<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\NoteDemoUse\NoteDemoUseCommand;
use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Commands\SettleDemo\SettleDemoCommand;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleDemoCommand::class)]
final class SettleDemoTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_five_quiet_minutes_stop_a_demo_and_a_use_puts_that_off(): void
    {
        $demo = $this->demo();

        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new(1)));

        $this->travel(4)->minutes();
        $this->dispatch(new NoteDemoUseCommand($demo->id, DemoRunData::new(1)));
        $this->travel(4)->minutes();
        $this->dispatch(new SettleDemoCommand($demo->id));

        $this->assertSame(DemoState::Idle, $this->kept($demo)->state);

        $this->travel(1)->minutes();
        $this->dispatch(new SettleDemoCommand($demo->id));

        $this->assertSame(DemoState::Stopped, $this->kept($demo)->state);
        $this->assertSame(DemoStopReason::Quiet, $this->kept($demo)->stop_reason);
    }

    public function test_eight_hours_stop_a_demo_that_is_used_all_along(): void
    {
        $demo = $this->demo();

        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new(1)));
        $this->dispatch(new NoteDemoUseCommand($demo->id, DemoRunData::new(1)));

        $this->travel(8)->hours();

        $this->dispatch(new NoteDemoUseCommand($demo->id, DemoRunData::new(1)));
        $this->dispatch(new SettleDemoCommand($demo->id));

        $this->assertSame(DemoStopReason::MaximumTime, $this->kept($demo)->stop_reason);
    }

    public function test_an_app_that_never_answers_fails_after_a_minute(): void
    {
        $demo = $this->demo();

        $this->travel(61)->seconds();
        $this->dispatch(new SettleDemoCommand($demo->id));

        $this->assertSame(DemoState::Failed, $this->kept($demo)->state);
        $this->assertSame(DemoFailure::NoAnswer, $this->kept($demo)->failure);
    }
}
