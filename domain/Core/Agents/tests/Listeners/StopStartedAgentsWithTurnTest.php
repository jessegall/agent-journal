<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Codex\ExecDriver;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Domain\Core\Agents\Listeners\StopStartedAgentsWithTurn;
use Domain\Core\Agents\Tests\Support\StopsFamilies;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopStartedAgentsWithTurn::class)]
final class StopStartedAgentsWithTurnTest extends EngineTestCase
{
    use StopsFamilies;

    public function test_a_pause_stops_nothing_below(): void
    {
        $this->actor();
        $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        [$parent, $child] = $this->assignedFamily();

        $parentRun = $this->turnOf($parent, ExecDriver::class);
        $childRun = $this->turnOf($child, ExecDriver::class);

        $this->dispatch(new StopDriverRunCommand($parentRun->id, StoppedWork::Paused));

        $this->assertFalse($childRun->refresh()->is_stop_requested);
    }
}
