<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(EndDriverRunCommand::class)]
final class EndDriverRunTest extends EngineTestCase
{
    public function test_an_ended_run_is_marked_ended_and_raises_its_end(): void
    {
        $actorId = $this->actor()->actorId();
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf('token'), StreamJsonDriver::class, workingFolder: None::create()));

        $this->recordEvents();

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertRaised(DriverRunEnded::class);
    }
}
