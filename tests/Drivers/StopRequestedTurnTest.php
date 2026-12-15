<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Listeners\StopRequestedTurn;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\DriverRunStore;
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
}
