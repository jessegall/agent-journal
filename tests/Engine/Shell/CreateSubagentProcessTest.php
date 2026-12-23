<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\CreateSubagentProcess\CreateSubagentProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(CreateSubagentProcessCommand::class)]
final class CreateSubagentProcessTest extends EngineTestCase
{
    use MovesCommandsToBackground;

    public function test_a_request_of_a_native_subagent_gets_one_process_that_runs_since_the_request(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $requestId = $this->requestShellOfSubagent($runId);

        $this->travel(6)->minutes();
        $this->dispatch(new CreateSubagentProcessCommand($runId, $requestId));
        $this->dispatch(new CreateSubagentProcessCommand($runId, $requestId));

        $process = Process::query()->sole();

        $this->assertSame('node shot.cjs', $process->command);
        $this->assertTrue($process->isOfSubagent());
        $this->assertSame(6, $process->minutesRunning());
    }

    public function test_the_process_ends_with_the_tool_of_the_subagent(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $this->dispatch(new CreateSubagentProcessCommand($runId, $this->requestShellOfSubagent($runId)));
        $this->finishShellOfSubagent($runId, 'done');

        $this->assertSame(ProcessStatus::Finished, Process::query()->sole()->status);
    }

    public function test_a_request_of_the_agent_itself_or_of_a_run_that_ended_gets_none(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $agentRequestId = $this->recordShellHook($runId, 'PreToolUse', ['tool_use_id' => 'own'], 'npm ci');
        $requestId = $this->requestShellOfSubagent($runId);
        $before = Process::query()->count();

        $this->dispatch(new CreateSubagentProcessCommand($runId, $agentRequestId));
        $this->dispatch(new EndDriverRunCommand($runId));
        $this->dispatch(new CreateSubagentProcessCommand($runId, $requestId));

        $this->assertSame($before, Process::query()->count());
    }
}
