<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Events\ProcessTypeUpdated;
use App\Engine\Shell\Exceptions\ProcessRefused;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(UpdateProcessCommand::class)]
final class UpdateProcessTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_a_process_becomes_a_server(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->recordEvents();

        $updated = $this->dispatch(new UpdateProcessCommand($process->id, UpdateProcessData::new(ProcessType::Server)));

        $this->assertSame(ProcessType::Server, $updated->type);
        $this->assertRaised(ProcessTypeUpdated::class);
    }

    public function test_a_command_the_driver_moved_and_a_process_that_ended_are_refused(): void
    {
        $this->workingAgent();

        $server = UpdateProcessData::new(ProcessType::Server);
        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);
        $ended = $this->startProcess();

        $this->dispatch(new StopProcessCommand($ended->id));

        foreach ([$moved->id, $ended->id] as $processId) {
            $this->assertThrows(
                fn () => $this->dispatch(new UpdateProcessCommand($processId, $server)),
                ProcessRefused::class,
            );
        }
    }
}
