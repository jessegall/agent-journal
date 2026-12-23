<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\RecordFailedStop\RecordFailedStopCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessStopFailed;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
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

    public function test_its_place_in_the_line_goes_to_the_next_process(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);
        $waiting = $this->startProcess();

        $this->assertSame(ProcessStatus::Queued, $waiting->status);

        $this->dispatch(new RecordFailedStopCommand($moved->id));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
    }
}
