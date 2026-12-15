<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\ProcessReader;
use App\Engine\Testing\Attributes\EngineTest;
use Illuminate\Support\Facades\DB;
use PhpOption\None;
use PhpOption\Some;

#[EngineTest(ProcessReader::class)]
final class ProcessReaderTest extends TestDomainTestCase
{
    private const string COMMAND = 'echo hello';

    public function test_a_shell_call_before_and_after_keeps_a_finished_process_with_its_output(): void
    {
        $runId = $this->workInRun($this->actor(), 'box:x')->id;

        $this->listen($runId, 'PreToolUse', ShellCall::requested('call-1', self::COMMAND));
        $this->listen($runId, 'PostToolUse', new ShellCall('call-1', self::COMMAND, new Some("hello\n")));

        $process = $this->app->make(ProcessReader::class)->findByToolCall($runId, 'call-1')->get();

        $this->assertSame(self::COMMAND, $process->command);
        $this->assertSame("hello\n", $process->output->get());
        $this->assertSame(ProcessStatus::Finished, $process->status);
    }

    public function test_a_finished_process_cannot_finish_again(): void
    {
        $runId = $this->workInRun($this->actor(), 'box:x')->id;

        $call = ShellCall::requested('call-2', 'true');

        $this->listen($runId, 'PreToolUse', $call);
        $this->listen($runId, 'PostToolUse', $call);

        $process = $this->app->make(ProcessReader::class)->findByToolCall($runId, 'call-2')->get();
        $finish = new FinishProcessCommand($process->id, new FinishProcessData(''));

        $this->assertThrows(fn () => $this->dispatch($finish), ProcessRefused::class);
    }

    public function test_the_end_of_a_megabyte_of_output_is_read_without_the_rest(): void
    {
        $runId = $this->workInRun($this->actor(), 'box:x')->id;

        $lines = [];

        foreach (range(1, 20000) as $number) {
            $lines[] = str_pad((string) $number, 50, '.');
        }

        $output = implode("\n", $lines);

        $this->listen($runId, 'PreToolUse', ShellCall::requested('call-3', self::COMMAND));
        $this->listen($runId, 'PostToolUse', new ShellCall('call-3', self::COMMAND, new Some($output)));

        $processId = $this->app->make(ProcessReader::class)->findByToolCall($runId, 'call-3')->get()->id;

        DB::enableQueryLog();

        $process = $this->app->make(ProcessReader::class)->read($processId, 200);
        $query = DB::getQueryLog()[0]['query'];

        $this->assertStringContainsString('right(output', $query);
        $this->assertSame(end($lines), last(explode("\n", $process->output->get())));
        $this->assertCount(200, explode("\n", $process->output->get()));
    }

    private function listen(string $runId, string $event, ShellCall $call): void
    {
        $hookCall = new HookCall($event, 'Bash', new Some($call), [], ToolType::Shell, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $hookCall, HookResponse::neutral()));
    }
}
