<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\EndUnstartedProcess\EndUnstartedProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\StartsPlacedProcesses;

#[TestSubject(EndUnstartedProcessCommand::class)]
final class EndUnstartedProcessTest extends AgentContainerTestCase
{
    use StartsPlacedProcesses;

    public function test_a_process_no_machine_took_ends_with_why(): void
    {
        $this->workingAgent();
        $this->withMadeUpPlace();
        $process = $this->startOn('Atlas');

        $this->dispatch(new EndUnstartedProcessCommand($process->id, 'Atlas is offline'));

        $ended = Process::query()->findOrFail($process->id);

        $this->assertSame(ProcessStatus::Finished, $ended->status);
        $this->assertSame(StartProcess::NOT_STARTED, $ended->exit_code->get());
        $this->assertSame('Atlas is offline', $ended->output->get());
    }
}
