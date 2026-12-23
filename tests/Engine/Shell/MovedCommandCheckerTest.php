<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\AgentContainer;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\TerminalProcessQueue;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessAskedAbout;
use App\Engine\Shell\Events\ProcessStopFailed;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\MovedCommandChecker;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\Tests;
use Tests\Support\MovesCommandsToBackground;

#[Tests(MovedCommandChecker::class)]
final class MovedCommandCheckerTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_a_command_whose_last_segment_stopped_a_minute_ago_ends_with_its_code(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        [$moved, $first, $second] = $this->movedCommandWithSegments($this->containerRun(), 2);
        $waiting = $this->startProcess();

        $this->signal($first, ShellSegmentSignal::Started);
        $this->signal($first, ShellSegmentSignal::Stopped, 1);
        $this->signal($second, ShellSegmentSignal::Started);
        $this->travel(10)->minutes();
        $this->signal($second, ShellSegmentSignal::Stopped, 3);

        $this->travel(30)->seconds();
        $this->checkAll();
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
        $this->assertSame(ProcessStatus::Queued, $waiting->status);

        $this->travel(30)->seconds();
        $this->checkAll();
        $this->assertSame(ProcessStatus::Finished, $moved->refresh()->status);
        $this->assertSame(3, $moved->exit_code->get());
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
    }

    public function test_a_command_stays_while_a_segment_runs_also_one_that_runs_again_in_a_loop(): void
    {
        [$moved, $first, $second] = $this->movedCommandWithSegments($this->containerRun(), 2);

        $this->signal($first, ShellSegmentSignal::Started);
        $this->signal($second, ShellSegmentSignal::Started);
        $this->signal($second, ShellSegmentSignal::Stopped);
        $this->travel(10)->minutes();
        $this->checkAll();
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        $this->signal($first, ShellSegmentSignal::Stopped);
        $this->signal($first, ShellSegmentSignal::Started);
        $this->travel(10)->minutes();
        $this->checkAll();
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
    }

    public function test_the_end_of_the_run_ends_a_command_of_which_nothing_is_known_to_run(): void
    {
        $runId = $this->containerRun();
        [$running, $segment] = $this->movedCommandWithSegments($runId, 1);
        $unknown = $this->moveCommandToBackground($runId, 'time make', 'other-call');

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(10)->minutes();
        $this->checkAll();
        $this->assertSame(ProcessStatus::Running, $unknown->refresh()->status);

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame(ProcessStatus::Finished, $unknown->refresh()->status);
        $this->assertSame(ProcessStatus::Running, $running->refresh()->status);
    }

    public function test_the_agent_is_asked_once_about_a_command_that_runs_for_long(): void
    {
        [$moved, $segment] = $this->movedCommandWithSegments($this->containerRun(), 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->recordEvents();
        $this->travel(29)->minutes();
        $this->checkAll();
        $this->assertNotRaised(ProcessAskedAbout::class);

        $this->travel(1)->minutes();
        $this->checkAll();
        $this->assertRaised(
            ProcessAskedAbout::class,
            static fn (ProcessAskedAbout $asked): bool => $asked->processId === $moved->id
                && $asked->minutesLeft === 30,
        );

        $this->recordEvents();
        $this->travel(10)->minutes();
        $this->checkAll();
        $this->assertNotRaised(ProcessAskedAbout::class);
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
    }

    public function test_an_answer_that_names_the_command_starts_its_time_again(): void
    {
        $runId = $this->containerRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(30)->minutes();
        $this->checkAll();
        $this->travel(20)->minutes();
        $this->useJournalTool($runId, 'processes_read', ['process' => $moved->id]);
        $this->checkAll();

        $this->recordEvents();
        $this->travel(29)->minutes();
        $this->checkAll();
        $this->assertNotRaised(ProcessAskedAbout::class);
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
        $this->assertFalse($moved->isStopRequested());

        $this->travel(1)->minutes();
        $this->checkAll();
        $this->assertRaised(ProcessAskedAbout::class);
    }

    public function test_a_command_without_an_answer_is_stopped_in_its_container_and_keeps_its_place_until_then(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $runId = $this->containerRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);
        $waiting = $this->startProcess();

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(30)->minutes();
        $this->checkAll();
        $this->useJournalTool($runId, 'processes_read', ['process' => $waiting->id]);
        $this->travel(30)->minutes();
        $this->checkAll();

        $this->assertSame(
            ['/usr/local/bin/journal-process-stop', '--part', $segment, '/run/journal-driver/processes'],
            $this->lastExec()->command,
        );
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
        $this->assertSame(ProcessStatus::Queued, Process::query()->findOrFail($waiting->id)->status);

        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($moved->actor_id)->processesFolderIn($root);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$segment}.code", "143\n");
        $this->checkAll();

        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
    }

    public function test_a_command_in_a_terminal_is_stopped_by_its_waiter_and_ends_with_its_report(): void
    {
        $actor = $this->actor();
        $run = $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        ));
        [$moved, $segment] = $this->movedCommandWithSegments($run->id, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(30)->minutes();
        $this->checkAll();
        $this->travel(30)->minutes();
        $this->checkAll();

        $work = $this->domain(TerminalProcessQueue::class)->take($actor->actorId(), [], []);

        $this->assertSame([$segment], $work->parts);
        $this->assertSame([], $work->stops);
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        $this->signal($segment, ShellSegmentSignal::Stopped, 143);

        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
    }

    public function test_the_agent_is_told_once_that_a_command_could_not_be_stopped_and_it_keeps_its_place(): void
    {
        [$moved, $segment] = $this->movedCommandWithSegments($this->containerRun(), 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(30)->minutes();
        $this->checkAll();
        $this->travel(30)->minutes();
        $this->checkAll();

        $this->recordEvents();
        $this->travel(2)->minutes();
        $this->checkAll();
        $this->assertRaised(ProcessStopFailed::class);

        $this->recordEvents();
        $this->travel(2)->minutes();
        $this->checkAll();
        $this->assertNotRaised(ProcessStopFailed::class);
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
    }

    public function test_a_command_nothing_is_known_of_is_let_go_at_its_limit_as_one_that_may_still_run(): void
    {
        $moved = $this->moveCommandToBackground($this->containerRun(), 'time make');

        $this->travel(30)->minutes();
        $this->checkAll();
        $this->recordEvents();
        $this->travel(30)->minutes();
        $this->checkAll();

        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => $ended->mayStillRun,
        );
    }

    public function test_a_process_the_agent_started_has_no_limit(): void
    {
        $this->containerRun();
        $started = $this->startProcess();

        $this->recordEvents();
        $this->travel(5)->hours();
        $this->checkAll();
        $this->travel(5)->hours();
        $this->checkAll();

        $this->assertNotRaised(ProcessAskedAbout::class);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($started->id)->status);
    }

    /**
     * Runs the round of every minute.
     */
    private function checkAll(): void
    {
        $this->app->make(MovedCommandChecker::class)();
    }

    /**
     * Signs in an agent that works in its container, and gives the id of its run.
     */
    private function containerRun(): string
    {
        $this->workingAgent();

        return DriverRun::query()->issuedToken('run-token')->firstOrFail()->id;
    }

    /**
     * Moves a command to the background whose line has this many segments, and gives its process with their ids.
     *
     * @param  string  $runId
     * @param  int  $count
     * @return list<mixed>
     */
    private function movedCommandWithSegments(string $runId, int $count): array
    {
        $moved = $this->moveCommandToBackground($runId);
        $ids = array_map(static fn (): string => (string) Str::ulid(), range(1, $count));
        $segments = array_map(
            static fn (string $id): WrappedSegmentData => WrappedSegmentData::from(['id' => $id, 'text' => 'npm test']),
            $ids,
        );

        $this->dispatch(new RecordShellSegmentsCommand(
            $moved->actor_id,
            $moved->tool_call_id,
            $moved->command,
            $moved->command,
            $segments,
        ));

        return [$moved, ...$ids];
    }

    /**
     * Records that the segment started or stopped now.
     */
    private function signal(string $segmentId, ShellSegmentSignal $signal, int $exitCode = 0): void
    {
        $data = RecordShellSegmentSignalData::new($signal, now()->getTimestamp(), $exitCode);

        $this->dispatch(new RecordShellSegmentSignalCommand($segmentId, $data));
    }

    /**
     * Records the agent asking to use a tool of the journal with the input.
     *
     * @param  string  $runId
     * @param  string  $tool
     * @param  array<string, mixed>  $input
     */
    private function useJournalTool(string $runId, string $tool, array $input): void
    {
        $call = new HookCall(
            'PreToolUse',
            ['tool_use_id' => (string) Str::ulid(), 'tool_input' => $input],
            ToolType::Other,
            toolName: new Some("mcp__journal__{$tool}"),
        );

        $this->dispatch(new RecordHookCallCommand(
            $runId,
            $call->withHookId((string) Str::ulid()),
            HookResponse::neutral(),
        ));
    }
}
