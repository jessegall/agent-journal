<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\RecordHookCalls\RecordHookCallsCommand;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\RequestProcessReview\RequestProcessReviewCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessorUse;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\ProcessReviewRequested;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessorTimeCache;
use App\Engine\Shell\ProcessSupervisor;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(RequestProcessReviewCommand::class)]
final class RequestProcessReviewTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;
    use MovesCommandsToBackground;

    public function test_the_request_holds_what_is_known_of_a_process(): void
    {
        $actorId = $this->workingAgent();
        $process = $this->startProcess();
        $times = $this->app->make(ProcessorTimeCache::class);
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($process->id, $start));
        $this->travel(4)->minutes();
        $times->record($actorId, [$process->id => 1.0]);
        $this->travel(1)->minutes();
        $times->record($actorId, [$process->id => 2.0]);
        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($process->id));

        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->processId === $process->id
                && $event->stopsAfterMinutes === 60
                && ! $event->isRepeated
                && $event->activity->minutesRunning === 5
                && $event->activity->isOutputKnown
                && $event->activity->minutesSilent->isEmpty()
                && $event->activity->processorUse === ProcessorUse::Working,
        );

        $this->writeOutput($process, 'listening');
        $this->travelTo(now()->setTimestamp(time())->addMinutes(3));
        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($process->id));

        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->activity->minutesSilent->select(3)->isDefined(),
        );
    }

    public function test_the_output_of_a_moved_command_is_not_known(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($moved->id));

        $this->assertTrue($moved->refresh()->asked_at->isDefined());
        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->processId === $moved->id
                && $event->stopsAfterMinutes === 60
                && ! $event->activity->isOutputKnown
                && $event->activity->processorUse === ProcessorUse::Unknown,
        );
    }

    public function test_a_later_request_says_what_is_left_of_the_time_since_the_first(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        $this->dispatch(new RequestProcessReviewCommand($process->id));
        $this->travel(20)->minutes();
        $this->recordEvents();
        $this->dispatch(new RequestProcessReviewCommand($process->id));

        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $event): bool => $event->stopsAfterMinutes === 40 && $event->isRepeated,
        );
    }

    /**
     * @param  string  $tool
     * @param  array<string, string>  $input  where {id} and {number} stand for those of the process
     */
    #[DataProvider('looks')]
    public function test_a_tool_that_names_the_process_is_a_look_at_it(string $tool, array $input): void
    {
        $this->workingAgent();
        $process = $this->startProcess();

        $this->dispatch(new RequestProcessReviewCommand($process->id));
        $this->travel(1)->minutes();
        $this->useTool($tool, self::naming($process, $input));

        $this->assertTrue(Process::query()->findOrFail($process->id)->hasNewReply());
    }

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function looks(): array
    {
        return [
            'reading it' => ['mcp__journal__processes_read', ['process' => '{number}']],
            'waiting for it' => ['mcp__journal__processes_await', ['process' => '{id}']],
            'stopping it' => ['mcp__journal__processes_stop', ['process' => '#{number}']],
            'changing it' => ['mcp__journal__processes_update', ['process' => 'process {number}']],
            'a shell line with its log' => ['Bash', ['command' => 'tail /run/processes/{id}.log']],
            'a shell line with its number' => ['Bash', ['command' => 'echo "Process {number} runs"']],
        ];
    }

    public function test_a_look_at_another_process_or_before_the_request_is_none(): void
    {
        $this->workingAgent();
        $process = $this->startProcess();
        $other = $this->startProcess('npm run build');
        $read = self::naming($process, ['process' => '{id}']);

        $this->useTool('mcp__journal__processes_read', $read);
        $this->travel(1)->minutes();
        $this->dispatch(new RequestProcessReviewCommand($process->id));
        $this->useTool('mcp__journal__processes_read', self::naming($other, ['process' => '{number}']));

        $this->assertFalse(Process::query()->findOrFail($process->id)->hasNewReply());
    }

    public function test_a_look_that_comes_with_a_batch_of_hooks_counts(): void
    {
        $this->workingAgent();
        $process = $this->startProcess();

        $this->dispatch(new RequestProcessReviewCommand($process->id));

        $call = self::toolCall('mcp__journal__processes_read', self::naming($process, ['process' => '{id}']));
        $observed = [new ObservedHookCall($call, HookResponse::neutral())];

        $this->dispatch(new RecordHookCallsCommand(DriverRun::query()->sole()->id, $observed));

        $this->assertTrue(Process::query()->findOrFail($process->id)->hasNewReply());
    }

    public function test_checking_a_review_reads_no_tool_call(): void
    {
        $this->workingAgent();
        $process = $this->startProcess();

        $this->dispatch(new RequestProcessReviewCommand($process->id));
        $this->useTool('mcp__journal__processes_read', self::naming($process, ['process' => '{id}']));

        $reviewed = Process::query()->findOrFail($process->id);
        $check = fn () => $this->assertTrue($reviewed->hasNewReply());

        $this->assertSame([], $this->queriesOn('driver_run_hook_calls', $check));

        $this->app->make(ProcessSupervisor::class)();

        $this->assertTrue($reviewed->refresh()->kept_at->isDefined());
    }

    public function test_nothing_is_asked_about_a_command_that_ended(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->dispatch(new FinishProcessCommand($moved->id, FinishProcessData::new(0)));

        $this->expectException(ProcessRefused::class);

        $this->dispatch(new RequestProcessReviewCommand($moved->id));
    }

    /**
     * The input with the id and the number of the process in place of their names.
     *
     * @param  ProcessResource  $process
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private static function naming(ProcessResource $process, array $input): array
    {
        $number = (string) Process::query()->findOrFail($process->id)->number->get();
        $names = ['{id}' => $process->id, '{number}' => $number];

        return array_map(static fn (string $value): string => strtr($value, $names), $input);
    }

    /**
     * @param  string  $tool
     * @param  array<string, string>  $input
     */
    private static function toolCall(string $tool, array $input): HookCall
    {
        $call = new HookCall(
            'PreToolUse',
            ['tool_use_id' => (string) Str::ulid(), 'tool_input' => $input],
            ToolType::Other,
            toolName: new Some($tool),
        );

        return $call->withHookId((string) Str::ulid());
    }

    /**
     * Records the agent asking to use the tool with the input.
     *
     * @param  string  $tool
     * @param  array<string, string>  $input
     */
    private function useTool(string $tool, array $input): void
    {
        $call = self::toolCall($tool, $input);
        $runId = DriverRun::query()->sole()->id;

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }
}
