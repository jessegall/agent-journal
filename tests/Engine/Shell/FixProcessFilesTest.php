<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\FixProcessFiles\FixProcessFilesCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessFilesWanted;
use App\Engine\Shell\Models\Process;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Engine\Fixtures\MadeUpPlaceSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\StartsPlacedProcesses;

#[TestSubject(FixProcessFilesCommand::class)]
final class FixProcessFilesTest extends AgentContainerTestCase
{
    use StartsPlacedProcesses;

    public function test_a_placed_process_asks_for_its_files_and_runs_once_they_are_stored(): void
    {
        $this->workingAgent();
        $this->withMadeUpPlace();
        $this->recordEvents();

        $process = $this->startOn('Atlas');

        $this->assertRaised(
            ProcessFilesWanted::class,
            fn (ProcessFilesWanted $wanted): bool => $wanted->processId === $process->id
                && $wanted->machineId === MadeUpPlaceSource::MACHINE,
        );

        $this->dispatch(new FixProcessFilesCommand($process->id));

        $stored = Process::query()->findOrFail($process->id);

        $this->assertSame(ProcessStatus::Running, $stored->status);
        $this->assertTrue($stored->files_fixed_at->isDefined());
    }
}
