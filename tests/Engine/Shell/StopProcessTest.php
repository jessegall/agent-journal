<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(StopProcessCommand::class)]
final class StopProcessTest extends AgentContainerTestCase
{
    public function test_a_running_process_stops_with_what_it_printed_and_reports_its_end(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->writeOutput($started, 'listening');
        $this->recordEvents();

        $this->dispatch(new StopProcessCommand($started->id));

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(ProcessStatus::Stopped, $process->status);
        $this->assertSame('listening', $process->output->get());
        $this->assertRaised(
            ShellSegmentStopped::class,
            static fn (ShellSegmentStopped $stopped): bool => $stopped->segmentId === $started->id,
        );
    }

    public function test_a_process_that_ended_is_not_stopped(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new StopProcessCommand($started->id));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new StopProcessCommand($started->id));
    }

    public function test_stopping_a_queued_process_does_not_send_it_to_the_launcher(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $first = $this->startProcess();
        $queued = $this->startProcess();
        $remaining = $this->startProcess();
        $execs = count($this->docker->execs);

        $this->recordEvents();
        $stopped = $this->dispatch(new StopProcessCommand($queued->id));

        $this->assertSame(ProcessStatus::Stopped, $stopped->status);
        $this->assertTrue($stopped->startedAt->isEmpty());
        $this->assertCount($execs, $this->docker->execs);
        $this->assertNotRaised(ShellSegmentStopped::class);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($first->id)->status);
        $this->assertSame(1, Process::query()->findOrFail($remaining->id)->queuePosition());
    }
}
