<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Listeners\StopRequestedTurn;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\ListenerTest;

#[ListenerTest(StopRequestedTurn::class)]
final class StopRequestedTurnTest extends AgentContainerTestCase
{
    public function test_a_requested_stop_ends_the_program_of_the_turn_in_its_container(): void
    {
        $this->workingAgent();

        $run = $this->app->make(DriverRunStore::class)->workingRunOf('inbox:chat')->get();

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->assertSame([
            '/usr/local/bin/journal-process-stop',
            'turn',
            '/run/journal-driver/processes',
        ], $this->lastExec()->command);
    }

    public function test_a_requested_stop_of_a_terminal_run_leaves_the_container_alone(): void
    {
        $actorId = $this->actor()->actorId();
        $tokenHash = DriverRun::hashOf('terminal-token');
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $tokenHash, TerminalDriver::class, workingFolder: None::create()));

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->assertSame([], $this->docker->execs);
    }
}
