<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Mcp\JournalServer;
use App\Mcp\Tools\StopProcessTool;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\ToolTest;

#[ToolTest(StopProcessTool::class)]
final class StopProcessToolTest extends AgentContainerTestCase
{
    public function test_a_stopped_process_keeps_what_it_printed_and_ends_the_wait_for_it(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->writeOutput($process, 'listening');

        $this->recordEvents();

        JournalServer::tool(StopProcessTool::class, ['process' => $process->number->get()])
            ->assertHasNoErrors();

        $stopped = Process::query()->findOrFail($process->id);

        $this->assertSame(ProcessStatus::Stopped, $stopped->status);
        $this->assertSame('listening', $stopped->output->get());
        $this->assertRaised(
            ShellSegmentStopped::class,
            fn (ShellSegmentStopped $ended): bool => $ended->segmentId === $process->id,
        );
    }

    public function test_a_process_that_ended_is_not_stopped_again(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        JournalServer::tool(StopProcessTool::class, ['process' => $process->id])->assertHasNoErrors();

        $this->assertThrows(fn () => $this->dispatch(new StopProcessCommand($process->id)), ProcessRefused::class);
    }

    public function test_the_processes_of_a_container_that_is_gone_are_stopped(): void
    {
        $actorId = $this->workingAgent();
        $process = $this->startProcess();

        $this->app->make(DriverLauncher::class)->stopAgentContainer($actorId);

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($process->id)->status);
    }
}
