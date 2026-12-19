<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\ToolTest;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadProcessTool;
use Tests\Drivers\AgentContainerTestCase;

#[ToolTest(ReadProcessTool::class)]
final class ReadProcessToolTest extends AgentContainerTestCase
{
    public function test_a_running_process_is_read_by_its_last_lines(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->writeOutput($process, "first\nsecond\nthird\n");

        JournalServer::tool(ReadProcessTool::class, [
            'process' => $process->id,
            'lines' => 2,
        ])
            ->assertHasNoErrors()
            ->assertSee(ProcessStatus::Running->value)
            ->assertSee('third')
            ->assertDontSee('first');
    }

    public function test_a_process_that_ended_gives_its_code_and_its_output(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->writeOutput($process, 'one-failed');

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Stopped,
            'at' => 1.0,
            'exitCode' => 7,
        ])));

        $this->writeOutput($process, '');

        $this->assertSame(7, Process::query()->findOrFail($process->id)->exit_code->get());

        JournalServer::tool(ReadProcessTool::class, ['process' => $process->id])
            ->assertHasNoErrors()
            ->assertSee(ProcessStatus::Finished->value)
            ->assertSee('one-failed');
    }
}
