<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Enums\ProcessState;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Processes;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Some;

#[EngineTest(Processes::class)]
final class ProcessesTest extends TestDomainTestCase
{
    private const string RUN_ID = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_shell_call_before_and_after_keeps_a_finished_process_with_its_output(): void
    {
        $this->listen('PreToolUse', new ShellCall('call-1', 'echo hello', ''));
        $this->listen('PostToolUse', new ShellCall('call-1', 'echo hello', "hello\n"));

        $process = $this->app->make(Processes::class)->findByToolCall(self::RUN_ID, 'call-1')->get();

        $this->assertSame('echo hello', $process->command);
        $this->assertSame("hello\n", $process->output->get());
        $this->assertSame(ProcessState::Finished, $process->state);
    }

    public function test_a_finished_process_cannot_finish_again(): void
    {
        $call = new ShellCall('call-2', 'true', '');
        $this->listen('PreToolUse', $call);
        $this->listen('PostToolUse', $call);
        $process = $this->app->make(Processes::class)->findByToolCall(self::RUN_ID, 'call-2')->get();
        $finish = new FinishProcessCommand($this->actor()->getKey(), $process->id, $call);

        $this->assertThrows(fn () => $this->dispatch($finish), ProcessRefused::class);
    }

    private function listen(string $event, ShellCall $call): void
    {
        $hookCalled = new HookCalled(self::RUN_ID, $this->actor()->getKey(), 'shelf:x', $event, 'Bash', new Some($call), None::create());

        $this->app->make(Dispatcher::class)->dispatch($hookCalled);
    }
}
