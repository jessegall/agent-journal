<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\AskAboutProcess\AskAboutProcessCommand;
use App\Engine\Shell\Commands\KeepProcess\KeepProcessCommand;
use App\Engine\Shell\Events\ProcessKept;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(KeepProcessCommand::class)]
final class KeepProcessTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_time_of_the_command_starts_again(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->travel(30)->minutes();
        $this->dispatch(new AskAboutProcessCommand($moved->id, 30));
        $this->recordEvents();
        $this->dispatch(new KeepProcessCommand($moved->id));

        $moved->refresh();

        $this->assertTrue($moved->asked_at->isEmpty());
        $this->assertFalse($moved->runsUnaskedFor(30));
        $this->assertRaised(ProcessKept::class);
    }
}
