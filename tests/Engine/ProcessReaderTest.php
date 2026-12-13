<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\ProcessReader;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Some;

#[EngineTest(ProcessReader::class)]
final class ProcessReaderTest extends TestDomainTestCase
{
    private const string COMMAND = 'echo hello';

    private const string RUN_ID = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_shell_call_before_and_after_keeps_a_finished_process_with_its_output(): void
    {
        $this->listen('PreToolUse', ShellCall::requested('call-1', self::COMMAND));
        $this->listen('PostToolUse', new ShellCall('call-1', self::COMMAND, new Some("hello\n")));

        $process = $this->app->make(ProcessReader::class)->findByToolCall(self::RUN_ID, 'call-1')->get();

        $this->assertSame(self::COMMAND, $process->command);
        $this->assertSame("hello\n", $process->output->get());
        $this->assertSame(ProcessStatus::Finished, $process->status);
    }

    public function test_a_finished_process_cannot_finish_again(): void
    {
        $call = ShellCall::requested('call-2', 'true');

        $this->listen('PreToolUse', $call);
        $this->listen('PostToolUse', $call);

        $process = $this->app->make(ProcessReader::class)->findByToolCall(self::RUN_ID, 'call-2')->get();
        $finish = new FinishProcessCommand($process->id, new FinishProcessData(''));

        $this->assertThrows(fn () => $this->dispatch($finish), ProcessRefused::class);
    }

    private function listen(string $event, ShellCall $call): void
    {
        $hookCalled = new HookCalled(self::RUN_ID, $this->actor()->getKey(), 'box:x', $event, 'Bash', new Some($call), None::create(), None::create(), None::create());

        $this->app->make(Dispatcher::class)->dispatch($hookCalled);
    }
}
