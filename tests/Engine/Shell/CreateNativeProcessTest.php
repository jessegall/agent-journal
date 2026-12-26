<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\CreateNativeProcess\CreateNativeProcessCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(CreateNativeProcessCommand::class)]
final class CreateNativeProcessTest extends EngineTestCase
{
    use MovesCommandsToBackground;

    public function test_a_request_of_a_native_agent_gets_one_process_that_runs_since_the_request(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $requestId = $this->requestShellOfNative($runId);

        $this->travel(6)->minutes();
        $this->dispatch(new CreateNativeProcessCommand($runId, $requestId));
        $this->dispatch(new CreateNativeProcessCommand($runId, $requestId));

        $process = Process::query()->sole();

        $this->assertSame('node shot.cjs', $process->command);
        $this->assertTrue($process->isOfNative());
        $this->assertSame(6, $process->minutesRunning());
    }

    public function test_the_process_ends_with_the_tool_of_the_child(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $this->dispatch(new CreateNativeProcessCommand($runId, $this->requestShellOfNative($runId)));
        $this->finishShellOfNative($runId, 'done');

        $this->assertSame(ProcessStatus::Finished, Process::query()->sole()->status);
    }

    public function test_a_request_of_the_agent_itself_or_of_a_run_that_ended_gets_none(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;
        $agentRequestId = $this->recordShellHook($runId, 'PreToolUse', ['tool_use_id' => 'own'], 'npm ci');
        $requestId = $this->requestShellOfNative($runId);
        $before = Process::query()->count();

        $this->dispatch(new CreateNativeProcessCommand($runId, $agentRequestId));
        $this->dispatch(new EndDriverRunCommand($runId));
        $this->dispatch(new CreateNativeProcessCommand($runId, $requestId));

        $this->assertSame($before, Process::query()->count());
    }
}
