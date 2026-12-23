<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\AskAboutProcess\AskAboutProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Events\ProcessAskedAbout;
use App\Engine\Shell\Exceptions\ProcessRefused;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(AskAboutProcessCommand::class)]
final class AskAboutProcessTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_agent_is_asked_with_the_minutes_it_has_left(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->recordEvents();
        $this->dispatch(new AskAboutProcessCommand($moved->id, 30));

        $this->assertTrue($moved->refresh()->asked_at->isDefined());
        $this->assertRaised(
            ProcessAskedAbout::class,
            static fn (ProcessAskedAbout $asked): bool => $asked->processId === $moved->id
                && $asked->minutesLeft === 30,
        );
    }

    public function test_nothing_is_asked_about_a_command_that_ended(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->dispatch(new FinishProcessCommand($moved->id, FinishProcessData::new(0)));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new AskAboutProcessCommand($moved->id, 30));
    }
}
