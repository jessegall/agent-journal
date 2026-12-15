<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\CommandTest;
use Tests\Drivers\AgentContainerTestCase;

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
        $this->assertRaised(ShellSegmentStopped::class, static fn (ShellSegmentStopped $stopped): bool => $stopped->segmentId === $started->id);
    }

    public function test_a_process_that_ended_is_not_stopped(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new StopProcessCommand($started->id));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new StopProcessCommand($started->id));
    }
}
