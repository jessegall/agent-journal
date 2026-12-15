<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Events\ProcessCreated;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Testing\Attributes\ToolTest;
use App\Mcp\JournalServer;
use App\Mcp\Tools\StartProcessTool;
use Tests\Drivers\AgentContainerTestCase;

#[ToolTest(StartProcessTool::class)]
final class StartProcessToolTest extends AgentContainerTestCase
{
    private const string COMMAND = 'npm test';

    public function test_an_agent_starts_a_process_it_can_wait_for(): void
    {
        $actorId = $this->workingAgent();

        $this->recordEvents();

        JournalServer::tool(StartProcessTool::class, [
            'name' => 'tests',
            'command' => self::COMMAND,
        ])->assertHasNoErrors();

        $process = Process::query()->runningInBackground()->ofActor($actorId)->firstOrFail();
        $segments = $this->app->make(ShellSegmentCache::class);

        $this->assertSame(ProcessStatus::Running, $process->status);
        $this->assertContains($process->id, $this->lastExec()->command);
        $this->assertSame($process->id, $segments->awaitableSegmentOf($actorId, self::COMMAND)->get()->id);
        $this->assertRaised(ProcessCreated::class, fn (ProcessCreated $created): bool => $created->processId === $process->id);
    }

    public function test_an_agent_that_runs_nothing_starts_no_process(): void
    {
        $this->workingAgent();
        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->firstOrFail()->id));

        $this->expectException(ProcessRefused::class);

        $this->startProcess();
    }

    public function test_an_agent_without_a_container_starts_no_process(): void
    {
        $actorId = $this->workingAgent();

        $this->docker->removeContainer('container-1');

        try {
            $this->startProcess();

            $this->fail();
        } catch (ProcessRefused $refused) {
            $this->assertSame(ProcessRefused::noContainer()->refusal, $refused->refusal);
        }

        $this->assertSame(0, Process::query()->ofActor($actorId)->count());
    }

    public function test_a_process_whose_container_is_gone_when_it_starts_ends_with_the_shells_not_started_code(): void
    {
        $actorId = $this->workingAgent();
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('canStartFor')->andReturnTrue();
        $launcher->shouldReceive('start')->andReturnFalse();

        $this->startProcess();

        $process = Process::query()->ofActor($actorId)->firstOrFail();

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(127, $process->exit_code->get());
    }
}
