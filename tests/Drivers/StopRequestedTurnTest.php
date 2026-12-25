<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Listeners\StopRequestedTurn;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Support\Attributes\ListenerTest;

#[ListenerTest(StopRequestedTurn::class)]
final class StopRequestedTurnTest extends AgentContainerTestCase
{
    public function test_a_requested_stop_ends_the_driver_of_the_turn_in_its_container(): void
    {
        $this->workingAgent();

        $run = $this->app->make(DriverRunStore::class)->findFirst(DriverRunFilters::bySubjects('inbox:chat')->working())->get();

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

    public function test_a_stop_of_an_earlier_run_leaves_the_turn_of_the_next_one_alone(): void
    {
        $this->workingAgent();

        $run = $this->app->make(DriverRunStore::class)->findFirst(DriverRunFilters::bySubjects('inbox:chat')->working())->get();

        $this->dispatch(new CreateDriverRunCommand(
            $run->actorId,
            'other',
            DriverRun::hashOf('next-token'),
            StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        $before = count($this->docker->execs);

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->assertCount($before, $this->docker->execs);
    }
}
