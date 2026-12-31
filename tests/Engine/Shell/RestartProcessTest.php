<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\HoldProcess\HoldProcessCommand;
use App\Engine\Shell\Commands\RestartProcess\RestartProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Facades\File;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(RestartProcessCommand::class)]
final class RestartProcessTest extends AgentContainerTestCase
{
    public function test_a_held_process_runs_again_without_the_files_of_its_earlier_start(): void
    {
        $this->workingAgent();
        $process = $this->startProcess();

        $this->markStarted($process);
        $this->dispatch(new HoldProcessCommand($process->id));

        $execs = count($this->docker->execs);

        $this->dispatch(new RestartProcessCommand($process->id));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
        $this->assertCount($execs + 1, $this->docker->execs);
        $this->assertContains($process->id, $this->lastExec()->command);
        $this->assertSame([], File::glob(config('journal.accounts.driver_stdio_root')."/*/processes/{$process->id}.group"));
    }
}
