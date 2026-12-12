<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Exceptions\DriverRunRefused;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[EngineTest(StopDriverRunCommand::class)]
final class StopDriverRunTest extends EngineTestCase
{
    public function test_an_open_run_is_requested_to_stop(): void
    {
        $authenticatedActorId = $this->actor()->getKey();
        $run = $this->dispatch(new CreateDriverRunCommand($authenticatedActorId, 'inbox:chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));
        $this->recordEvents();

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->assertRaised(DriverRunStopRequested::class);
        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_stop_requested);
    }

    public function test_a_run_that_ended_is_refused(): void
    {
        $authenticatedActorId = $this->actor()->getKey();
        $run = $this->dispatch(new CreateDriverRunCommand($authenticatedActorId, 'inbox:chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->expectExceptionObject(DriverRunRefused::ended($run->id));

        $this->dispatch(new StopDriverRunCommand($run->id));
    }
}
