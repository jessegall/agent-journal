<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordFailedStop\RecordFailedStopCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessStopFailed;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(RecordFailedStopCommand::class)]
final class RecordFailedStopTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_command_goes_on_and_its_failed_stop_is_told(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->recordEvents();
        $this->dispatch(new RecordFailedStopCommand($moved->id));

        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
        $this->assertRaised(
            ProcessStopFailed::class,
            static fn (ProcessStopFailed $failed): bool => $failed->processId === $moved->id,
        );
    }
}
