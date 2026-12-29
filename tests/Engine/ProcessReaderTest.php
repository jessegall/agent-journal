<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(ProcessReader::class)]
final class ProcessReaderTest extends TestDomainTestCase
{
    use CountsDatabaseQueries;
    use StartsBackgroundProcesses;

    private const string COMMAND = 'echo hello';

    public function test_a_shell_call_before_and_after_keeps_a_finished_process_with_its_output(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $requestId = $this->listen($runId, 'PreToolUse', ShellCall::requested('call-1', self::COMMAND));

        $this->listen($runId, 'PostToolUse', new ShellCall(self::COMMAND, new Some("hello\n"), new Some('call-1')));

        $process = $this->app->make(ProcessReader::class)->findByToolCall($runId, $requestId)->get();

        $this->assertSame(self::COMMAND, $process->command);
        $this->assertSame("hello\n", $process->output->get());
        $this->assertSame(ProcessStatus::Finished, $process->status);
    }

    public function test_a_finished_process_cannot_finish_again(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $call = ShellCall::requested('call-2', 'true');

        $requestId = $this->listen($runId, 'PreToolUse', $call);

        $this->listen($runId, 'PostToolUse', $call);

        $process = $this->app->make(ProcessReader::class)->findByToolCall($runId, $requestId)->get();
        $finish = new FinishProcessCommand($process->id, FinishProcessData::new());

        $this->assertThrows(fn () => $this->dispatch($finish), ProcessRefused::class);
    }

    public function test_a_process_that_runs_says_how_far_it_is_and_hides_what_it_printed_for_a_bar(): void
    {
        $processId = $this->backgroundProcessOf($this->actor(), 'chat', 'judge', 'make');
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('usedMemoryOf')->andReturn(new None());
        $launcher->shouldReceive('outputOf')->andReturn(new Some("reads \e]9;4;1;45\x07files"));

        $details = $this->readProcess($processId, 5)->detailsAt(now());

        $this->assertSame('45%', $details['progress']);
        $this->assertSame('reads files', $details['output']);
    }

    public function test_the_end_of_a_megabyte_of_output_is_read_without_the_rest(): void
    {
        $runId = $this->workInRun($this->actor(), 'x')->id;

        $lines = [];

        foreach (range(1, 20000) as $number) {
            $lines[] = str_pad((string) $number, 50, '.');
        }

        $output = implode("\n", $lines);

        $requestId = $this->listen($runId, 'PreToolUse', ShellCall::requested('call-3', self::COMMAND));

        $this->listen($runId, 'PostToolUse', new ShellCall(self::COMMAND, new Some($output), new Some('call-3')));

        $processId = $this->app->make(ProcessReader::class)->findByToolCall($runId, $requestId)->get()->id;

        DB::enableQueryLog();

        $process = $this->readProcess($processId, 200);
        $query = DB::getQueryLog()[0]['query'];

        $this->assertStringContainsString('right(output', $query);
        $this->assertSame(end($lines), last(explode("\n", $process->process->output->get())));
        $this->assertCount(200, explode("\n", $process->process->output->get()));
    }

    public function test_one_process_and_twenty_are_read_with_the_same_queries(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 50));
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::WAITS_FOR_MEMORY, false));

        $ids = [$this->backgroundProcessOf($this->newActor(), 'chat', 'judge 1', 'make')];
        $one = $this->queriesToRead($ids);

        foreach (range(2, 20) as $number) {
            $ids[] = $this->backgroundProcessOf($this->newActor(), 'chat', "judge {$number}", 'make');
        }

        $this->assertSame($one, $this->queriesToRead($ids));
    }

    public function test_each_process_of_a_list_shows_all_its_last_lines(): void
    {
        foreach (['first', 'second', 'third'] as $name) {
            $this->backgroundProcessOf($this->newActor(), 'chat', $name, 'make');
        }

        $this->writesOutput("one\ntwo\nthree");

        $processes = $this->app->make(ProcessReader::class)->inBackgroundOf('chat');
        $running = array_filter($processes, static fn (ProcessResource $process): bool => $process->output->isDefined());
        $outputs = array_values(array_map(static fn (ProcessResource $process): string => $process->output->get(), $running));

        $this->assertGreaterThan(1, count($outputs));

        $this->assertSame(array_fill(0, count($outputs), "one\ntwo\nthree"), $outputs);
    }

    /**
     * How many queries reading the processes takes, for the terminal of their chat and for their cards.
     *
     * @param  list<string>  $ids
     * @return array{list: int, ends: int}
     */
    private function queriesToRead(array $ids): array
    {
        $this->writesOutput('files');
        $this->app->forgetScopedInstances();

        $processes = $this->app->make(ProcessReader::class);
        $list = $this->questionsOf(fn () => $this->assertCount(
            count($ids),
            $processes->inBackgroundOf('chat'),
        ));
        $ends = $this->questionsOf(fn () => $this->assertCount(count($ids), $processes->endsOf($ids)));

        return ['list' => count($list), 'ends' => count($ends)];
    }

    /**
     * Has every running process say it printed this.
     */
    private function writesOutput(string $output): void
    {
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('usedMemoryOf')->andReturn(new None());
        $launcher->shouldReceive('outputOf')->andReturn(new Some($output));
    }

    /**
     * The process with the last lines it printed, as a tool reads it.
     */
    private function readProcess(string $processId, int $linesLimit): ProcessObservation
    {
        $process = Process::query()->withOutputEnd()->whereKey($processId)->firstOrFail();

        return $this->app->make(ProcessReader::class)->observationOf($process, $linesLimit);
    }

    /**
     * Records a hook call of the run's shell tool under the driver's id of the call, and gives the id it was saved under.
     */
    private function listen(string $runId, string $event, ShellCall $call): string
    {
        $payload = ['tool_use_id' => $call->toolCallId->get()];

        $hookCall = new HookCall(
            $event,
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some($call),
            toolSummary: None::create(),
        );

        return $this->dispatch(new RecordHookCallCommand($runId, $hookCall, HookResponse::neutral()))->id;
    }
}
