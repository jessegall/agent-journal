<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopIdleProcess\StopIdleProcessCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\StopIdleProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(StopIdleProcessCommand::class)]
final class StopIdleProcessTest extends AgentContainerTestCase
{
    public function test_the_process_is_asked_to_end_and_keeps_for_how_long_it_did_nothing(): void
    {
        $this->workingAgent();

        $started = $this->startProcess();

        $this->dispatch(new StopIdleProcessCommand($started->id, StopIdleProcessData::new(3)));

        $process = Process::query()->findOrFail($started->id);

        $this->assertSame(ProcessStatus::Running, $process->status);
        $this->assertTrue($process->stopping()->isRequested());

        $end = RecordShellSegmentSignalData::new(ShellSegmentSignal::Stopped, now()->getTimestamp(), 143);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $end));

        $this->assertSame(ProcessStatus::Stopped, $process->refresh()->status);
        $this->assertSame(3, $process->idle_minutes->get());
        $this->assertSame(StopReason::Idle, $process->stop_reason->get());
        $this->assertTrue($process->stopper_actor_id->isEmpty());
    }
}
