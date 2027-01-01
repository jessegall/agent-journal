<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\NoteDemoUse\NoteDemoUseCommand;
use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteDemoUseCommand::class)]
final class NoteDemoUseTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_uses_close_together_write_once(): void
    {
        $demo = $this->demo();

        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new(1)));
        $this->dispatch(new NoteDemoUseCommand($demo->id, DemoRunData::new(1)));

        $first = $this->kept($demo)->last_activity_at;

        $this->travel(10)->seconds();
        $this->dispatch(new NoteDemoUseCommand($demo->id, DemoRunData::new(1)));

        $this->assertEquals($first, $this->kept($demo)->last_activity_at);

        $this->travel(10)->seconds();
        $this->dispatch(new NoteDemoUseCommand($demo->id, DemoRunData::new(1)));

        $this->assertGreaterThan($first, $this->kept($demo)->last_activity_at);
        $this->assertSame(DemoState::Running, $this->kept($demo)->state);
    }

    public function test_a_use_of_an_earlier_run_changes_nothing(): void
    {
        $demo = $this->demo();

        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new(1)));

        $this->dispatch(new NoteDemoUseCommand($demo->id, DemoRunData::new(2)));

        $this->assertSame(DemoState::Idle, $this->kept($demo)->state);
    }
}
