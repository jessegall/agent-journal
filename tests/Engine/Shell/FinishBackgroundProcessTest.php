<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Listeners\FinishBackgroundProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\ListenerTest;
use Tests\Drivers\AgentContainerTestCase;

#[ListenerTest(FinishBackgroundProcess::class)]
final class FinishBackgroundProcessTest extends AgentContainerTestCase
{
    public function test_a_background_process_that_reported_its_end_finishes_with_its_output_and_exit_code(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->writeOutput($started, 'built');

        $this->dispatch(new RecordShellSegmentSignalCommand($started->id, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Stopped,
            'at' => microtime(true),
            'exitCode' => 3,
        ])));

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame('built', $process->output->get());
        $this->assertSame(3, $process->exit_code->get());
    }

    public function test_a_segment_that_is_no_background_process_finishes_nothing(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new RecordShellSegmentSignalCommand('01M9MCQ7XKAE84GJKJ86Z3DTC1', RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Stopped,
            'at' => microtime(true),
            'exitCode' => 1,
        ])));

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($started->id)->status);
    }
}
