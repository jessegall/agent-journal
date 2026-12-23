<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadProcessTool;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\ToolTest;

#[ToolTest(ReadProcessTool::class)]
final class ReadProcessToolTest extends AgentContainerTestCase
{
    public function test_a_running_process_is_read_by_its_last_lines(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->writeOutput($process, "first\nsecond\nthird\n");

        JournalServer::tool(ReadProcessTool::class, [
            'process' => "process {$process->number->get()}",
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

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                $process->id,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, 1.0, 7),
            ),
        );

        $this->writeOutput($process, '');

        $this->assertSame(7, Process::query()->findOrFail($process->id)->exit_code->get());

        JournalServer::tool(ReadProcessTool::class, ['process' => $process->id])
            ->assertHasNoErrors()
            ->assertSee(ProcessStatus::Finished->value)
            ->assertSee('one-failed');
    }

    public function test_it_reads_queue_place_and_running_time(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $running = $this->startProcess();
        $signal = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp());
        $this->dispatch(new RecordShellSegmentSignalCommand($running->id, $signal));
        $this->startProcess();
        $queued = $this->startProcess();
        $this->travel(1)->minute();

        JournalServer::tool(ReadProcessTool::class, ['process' => $queued->id])
            ->assertHasNoErrors()
            ->assertSee(__('core.engine.shell.process_observation.queued', ['place' => '2nd']));

        $time = __('core.engine.shell.process_observation.minutes', ['minutes' => 1]);

        JournalServer::tool(ReadProcessTool::class, ['process' => $running->id])
            ->assertHasNoErrors()
            ->assertSee(__('core.engine.shell.process_observation.running', ['time' => $time]));
    }
}
