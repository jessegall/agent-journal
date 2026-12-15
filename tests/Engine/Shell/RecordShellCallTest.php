<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Listeners\RecordShellCall;
use App\Engine\Shell\Models\Process;
use App\Engine\Testing\Attributes\ListenerTest;
use PhpOption\None;
use PhpOption\Some;
use Tests\Engine\TestDomainTestCase;

#[ListenerTest(RecordShellCall::class)]
final class RecordShellCallTest extends TestDomainTestCase
{
    public function test_a_shell_call_that_was_requested_is_running_until_its_tool_finishes(): void
    {
        $runId = $this->workInRun($this->actor(), 'box:x')->id;

        $this->listen($runId, 'PreToolUse', ShellCall::requested('call-1', 'echo hello'));

        $this->assertSame(ProcessStatus::Running, Process::query()->firstOrFail()->status);

        $this->listen($runId, 'PostToolUse', new ShellCall('call-1', 'echo hello', new Some("hello\n")));

        $process = Process::query()->firstOrFail();

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame("hello\n", $process->output->get());
    }

    /**
     * Records a hook call of a shell tool in the run.
     */
    private function listen(string $runId, string $event, ShellCall $call): void
    {
        $hookCall = new HookCall($event, 'Bash', new Some($call), [], ToolType::Shell, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $hookCall, HookResponse::neutral()));
    }
}
