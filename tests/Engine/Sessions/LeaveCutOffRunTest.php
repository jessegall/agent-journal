<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Commands\LeaveCutOffRun\LeaveCutOffRunCommand;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(LeaveCutOffRunCommand::class)]
final class LeaveCutOffRunTest extends EngineTestCase
{
    public function test_nothing_goes_on_with_a_run_that_was_left(): void
    {
        $run = $this->workInRun($this->actor(), 'chat');

        $this->dispatch(new CutOffDriverRunCommand($run->actor_id, $run->id));

        $this->assertTrue($run->refresh()->is_to_go_on);

        $this->dispatch(new LeaveCutOffRunCommand($run->id));

        $this->assertFalse($run->refresh()->is_to_go_on);
        $this->assertSame(1, $run->times_cut_off);
    }
}
