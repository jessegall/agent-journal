<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\MeasureProcessLine\MeasureProcessLineCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessLineMeasured;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\ProcessSupervisor;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(MeasureProcessLineCommand::class)]
final class MeasureProcessLineTest extends AgentContainerTestCase
{
    public function test_each_agent_counts_once_from_its_oldest_process_in_line_and_a_native_child_is_one_of_its_own(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $running = $this->startProcess();
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($running->id, $start));
        $this->writeOutput($running, "first\nstill at it\n");
        $this->startProcess();
        $this->travel(4)->minutes();
        $this->startProcess();
        $this->queueForNativeChild();
        $this->travel(3)->minutes();
        $this->recordEvents();

        $this->app->make(ProcessSupervisor::class)();

        $this->assertRaised(
            ProcessLineMeasured::class,
            static fn (ProcessLineMeasured $line): bool => array_column($line->waiting, 'minutesWaiting') === [7, 3]
                && $line->waiting[0]->nativeKey->isEmpty()
                && $line->waiting[1]->nativeKey->select('a63b')->isDefined()
                && array_column($line->running, 'processId') === [$running->id]
                && $line->running[0]->activity->minutesRunning === 7
                && $line->running[0]->lastLine->select('still at it')->isDefined(),
        );
    }

    public function test_one_agent_that_waits_is_no_line(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $this->startProcess();
        $this->startProcess();
        $this->startProcess();
        $this->startProcess();
        $this->travel(1)->hours();
        $this->recordEvents();

        $read = [];
        Process::retrieved(static function (Process $process) use (&$read): void {
            $read[] = $process->id;
        });

        $this->dispatch(new MeasureProcessLineCommand());

        $this->assertCount(1, $read);
        $this->assertNotRaised(ProcessLineMeasured::class);
    }

    /**
     * Puts a process in line as one a native child of the agent started.
     */
    #[WritesRecords('a process of a native agent, which only its driver starts')]
    private function queueForNativeChild(): void
    {
        $process = $this->startProcess();

        Process::query()->whereKey($process->id)->update(['native_key' => 'a63b']);
    }
}
