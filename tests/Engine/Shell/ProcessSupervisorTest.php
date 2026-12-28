<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\HookProtocol;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Contracts\TerminalProcessQueue;
use App\Drivers\Contracts\TerminalProcessReports;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentRuns\RecordShellSegmentRunsCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Data\ShellSegmentRunData;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessReviewRequested;
use App\Engine\Shell\Events\ProcessStopFailed;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\ProcessSupervisor;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(ProcessSupervisor::class)]
final class ProcessSupervisorTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_a_command_whose_last_segment_stopped_a_minute_ago_ends_with_its_code(): void
    {
        [$moved, $first, $second] = $this->movedCommandWithSegments($this->containerRun(), 2);

        $this->signal($first, ShellSegmentSignal::Started);
        $this->signal($first, ShellSegmentSignal::Stopped, 1);
        $this->signal($second, ShellSegmentSignal::Started);
        $this->travel(10)->minutes();
        $this->signal($second, ShellSegmentSignal::Stopped, 3);

        $this->travel(30)->seconds();
        $this->superviseAll();
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        $this->travel(30)->seconds();
        $this->superviseAll();
        $this->assertSame(ProcessStatus::Finished, $moved->refresh()->status);
        $this->assertSame(3, $moved->exit_code->get());
    }

    public function test_a_command_stays_while_a_segment_runs_also_one_that_runs_again_in_a_loop(): void
    {
        [$moved, $first, $second] = $this->movedCommandWithSegments($this->containerRun(), 2);

        $this->signal($first, ShellSegmentSignal::Started);
        $this->signal($second, ShellSegmentSignal::Started);
        $this->signal($second, ShellSegmentSignal::Stopped);
        $this->travel(10)->minutes();
        $this->superviseAll();
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        $this->signal($first, ShellSegmentSignal::Stopped);
        $this->signal($first, ShellSegmentSignal::Started);
        $this->travel(10)->minutes();
        $this->superviseAll();
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);
    }

    public function test_the_end_of_the_run_ends_a_command_of_which_nothing_is_known_to_run(): void
    {
        $runId = $this->containerRun();
        [$running, $segment] = $this->movedCommandWithSegments($runId, 1);
        $unknown = $this->moveCommandToBackground($runId, 'time make', 'other-call');

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(10)->minutes();
        $this->superviseAll();
        $this->assertSame(ProcessStatus::Running, $unknown->refresh()->status);

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame(ProcessStatus::Finished, $unknown->refresh()->status);
        $this->assertSame(ProcessStatus::Running, $running->refresh()->status);
    }

    public function test_an_answer_that_names_the_command_starts_its_time_again(): void
    {
        $runId = $this->containerRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(50)->minutes();
        $this->superviseAll();
        $this->useJournalTool($runId, 'processes_read', ['process' => (string) $moved->number->get()]);
        $this->superviseAll();

        $this->travel(59)->minutes();
        $this->superviseAll();
        $this->assertFalse($moved->refresh()->stopping()->isRequested());

        $this->travel(60)->minutes();
        $this->superviseAll();
        $this->assertTrue($moved->refresh()->stopping()->isRequested());
    }

    public function test_a_command_without_an_answer_is_stopped_in_its_container_and_runs_until_it_is_gone(): void
    {
        $runId = $this->containerRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);
        $other = $this->startProcess();

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(30)->minutes();
        $this->superviseAll();
        $this->useJournalTool($runId, 'processes_read', ['process' => $other->id]);
        $this->travel(60)->minutes();
        $this->superviseAll();

        $this->assertSame(
            ['/usr/local/bin/journal-process-stop', '--part', $segment, '/run/journal-driver/processes'],
            $this->lastExec()->command,
        );
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($moved->actor_id)->processesFolderIn($root);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$segment}.code", "143\n");
        $this->superviseAll();

        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
    }

    public function test_a_command_in_a_terminal_is_stopped_by_its_waiter_and_ends_with_its_report(): void
    {
        $runId = $this->terminalRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(30)->minutes();
        $this->superviseAll();
        $this->travel(60)->minutes();
        $this->superviseAll();

        $work = $this->domain(TerminalProcessQueue::class)->take($runId, [], []);

        $this->assertSame([$segment], $work->segments);
        $this->assertSame([], $work->stops);
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        $this->signal($segment, ShellSegmentSignal::Stopped, 143);

        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
    }

    public function test_a_stop_waits_for_the_end_of_a_segment_whose_start_never_reached_the_journal(): void
    {
        $runId = $this->terminalRun();
        [$moved, $first, $unheard] = $this->movedCommandWithSegments($runId, 2);

        $this->signal($first, ShellSegmentSignal::Started);
        $this->signal($first, ShellSegmentSignal::Stopped);
        $this->dispatch(new StopProcessCommand($moved->id));

        $work = $this->domain(TerminalProcessQueue::class)->take($runId, [], []);

        $this->assertSame([$first, $unheard], $work->segments);

        $this->travel(1)->minutes();
        $this->superviseAll();

        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        $this->signal($unheard, ShellSegmentSignal::Stopped, 143);

        // Nothing on the row says that its end is unknown.
        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
        $this->assertTrue($moved->output->isEmpty());
    }

    public function test_a_stopped_command_whose_late_report_says_it_went_well_ends_as_stopped(): void
    {
        [$moved, $segment] = $this->movedCommandWithSegments($this->terminalRun(), 1);
        $at = (float) now()->getTimestamp();

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->dispatch(new StopProcessCommand($moved->id));

        $run = new ShellSegmentRunData($segment, $at, new Some($at + 1), 0);
        $this->dispatch(new RecordShellSegmentRunsCommand(RecordShellSegmentRunsData::new([$run])));

        $exitCode = $this->domain(ShellSegmentReader::class)->segment($segment)->get()->exitCode->get();

        $this->assertSame([ProcessStatus::Stopped, 143], [$moved->refresh()->status, $exitCode]);
        $this->assertTrue($moved->output->isEmpty());
    }

    public function test_what_is_left_of_a_command_the_driver_stopped_ends_too(): void
    {
        $runId = $this->containerRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->stopTask($runId, 'b2');
        $this->assertFalse($moved->refresh()->stopping()->isRequested());

        $this->stopTask($runId, 'b1');

        $this->assertTrue($moved->refresh()->stopping()->isRequested());
        $this->assertContains($segment, $this->lastExec()->command);
    }

    public function test_what_is_left_of_a_command_that_stopped_already_ends_when_the_driver_reports_the_stop(): void
    {
        $runId = $this->containerRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->signal($segment, ShellSegmentSignal::Stopped, 143);
        $this->notifyMovedCommandEnded($runId, 143, 'killed');

        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
        $this->assertSame(StopReason::Driver, $moved->stop_reason->get());
        $this->assertContains($segment, $this->lastExec()->command);
    }

    public function test_a_command_that_ended_by_itself_keeps_what_it_left(): void
    {
        $runId = $this->containerRun();
        [$moved, $segment] = $this->movedCommandWithSegments($runId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $execs = count($this->docker->execs);
        $this->notifyMovedCommandEnded($runId, 0, 'completed');

        $this->assertSame(ProcessStatus::Finished, $moved->refresh()->status);
        $this->assertCount($execs, $this->docker->execs);
    }

    public function test_the_agent_is_told_once_that_a_command_still_runs_after_its_stop_until_it_is_gone(): void
    {
        [$moved, $segment] = $this->movedCommandWithSegments($this->containerRun(), 1);
        $folder = new AgentContainer($moved->actor_id)->processesFolderIn(config('journal.accounts.driver_stdio_root'));

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/{$segment}.left", "running\n");

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(30)->minutes();
        $this->superviseAll();
        $this->travel(60)->minutes();
        $this->superviseAll();

        $this->recordEvents();
        $this->travel(2)->minutes();
        $this->superviseAll();
        $this->assertRaised(ProcessStopFailed::class);

        $this->recordEvents();
        $this->travel(2)->minutes();
        $this->superviseAll();
        $this->assertNotRaised(ProcessStopFailed::class);
        $this->assertSame(ProcessStatus::Running, $moved->refresh()->status);

        File::delete("{$folder}/{$segment}.left");

        $this->superviseAll();
        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
    }

    public function test_a_stop_nobody_can_confirm_ends_the_process_after_two_minutes_and_frees_its_place(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $process = $this->processAtTerminal();
        $waiting = $this->startProcess();

        $this->dispatch(new StopProcessCommand($process->id));

        // The cache with what runs is gone, as after a restart of Docker.
        $this->app->make(Repository::class)->clear();

        $this->travel(1)->minutes();
        $this->superviseAll();
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);

        $this->recordEvents();
        $this->travel(1)->minutes();
        $this->superviseAll();

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($process->id)->status);
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($waiting->id)->status);
        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => $ended->isEndUnknown,
        );
    }

    public function test_a_process_whose_start_was_lost_ends_with_the_reason_and_one_that_waits_for_its_terminal_stays(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
        $atTerminal = $this->processAtTerminal();
        $lost = $this->startProcess();

        $this->travel(20)->minutes();
        Process::query()->findOrFail($lost->id)->reserve();
        $this->travel(2)->minutes();
        $this->superviseAll();

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($lost->id)->status);

        $this->travel(1)->minutes();
        $this->superviseAll();

        $ended = Process::query()->findOrFail($lost->id);

        $this->assertSame(ProcessStatus::Finished, $ended->status);
        $this->assertSame(__('core.engine.shell.start_lost'), $ended->output->get());
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($atTerminal->id)->status);
    }

    public function test_a_process_whose_stop_failed_before_ends_once_nothing_of_it_is_seen(): void
    {
        $process = $this->processAtTerminal();

        $this->dispatch(new StopProcessCommand($process->id));

        $this->travel(2)->minutes();
        $this->domain(TerminalProcessReports::class)->noteRunning([$process->id]);
        $this->superviseAll();

        $failed = Process::query()->findOrFail($process->id);

        $this->assertSame(ProcessStatus::Running, $failed->status);
        $this->assertTrue($failed->stopping()->hasFailed());

        $this->travel(2)->minutes();
        $this->superviseAll();

        $this->assertSame(ProcessStatus::Stopped, $failed->refresh()->status);
        $this->assertSame(__('core.engine.shell.nothing_to_stop'), $failed->output->get());
    }

    public function test_a_command_nothing_is_known_of_is_let_go_at_its_limit_as_one_that_may_still_run(): void
    {
        $moved = $this->moveCommandToBackground($this->containerRun(), 'time make');

        $this->travel(30)->minutes();
        $this->superviseAll();
        $this->recordEvents();
        $this->travel(60)->minutes();
        $this->superviseAll();

        $this->assertSame(ProcessStatus::Stopped, $moved->refresh()->status);
        $this->assertSame(__('core.engine.shell.nothing_to_stop'), $moved->output->get());
        $this->assertRaised(
            BackgroundProcessEnded::class,
            static fn (BackgroundProcessEnded $ended): bool => $ended->isEndUnknown,
        );
    }

    public function test_a_process_the_agent_started_is_stopped_without_an_answer_and_goes_on_with_one(): void
    {
        $runId = $this->containerRun();
        $silent = $this->runningProcess();
        $replied = $this->runningProcess();

        $this->travel(5)->minutes();
        $this->superviseAll();
        $this->useJournalTool($runId, 'processes_await', ['process' => $replied->id]);
        $this->travel(59)->minutes();
        $this->superviseAll();
        $this->assertFalse(Process::query()->findOrFail($silent->id)->stopping()->isRequested());

        $this->travel(1)->minutes();
        $this->superviseAll();

        $this->assertTrue(Process::query()->findOrFail($silent->id)->stopping()->isRequested());
        $this->assertFalse(Process::query()->findOrFail($replied->id)->stopping()->isRequested());

        $this->signal($silent->id, ShellSegmentSignal::Stopped, 143);

        $this->assertSame(ProcessStatus::Stopped, Process::query()->findOrFail($silent->id)->status);
        $this->assertSame(StopReason::Unanswered, Process::query()->findOrFail($silent->id)->stop_reason->get());
        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($replied->id)->status);
    }

    public function test_a_server_is_never_stopped_whoever_put_it_in_the_background(): void
    {
        [$moved, $segment] = $this->movedCommandWithSegments($this->containerRun(), 1);
        $started = $this->runningProcess();

        $this->signal($segment, ShellSegmentSignal::Started);

        foreach ([$moved->id, $started->id] as $processId) {
            $this->travel(5)->minutes();
            $this->superviseAll();
            $this->dispatch(new UpdateProcessCommand($processId, UpdateProcessData::new(ProcessType::Server)));
        }

        $this->travel(5)->hours();
        $this->superviseAll();
        $this->superviseAll();

        $this->assertSame(2, Process::query()->runningInBackground()->count());
        $this->assertFalse($moved->refresh()->stopping()->isRequested());
    }

    public function test_a_process_that_does_nothing_for_three_minutes_is_stopped_and_every_other_goes_on(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 6));

        $stuck = $this->runningProcess();
        $busy = $this->runningProcess();
        $printing = $this->runningProcess();
        $server = $this->runningProcess();
        $waiting = $this->runningProcess();
        $unknown = $this->runningProcess();

        $this->dispatch(new UpdateProcessCommand($server->id, UpdateProcessData::new(ProcessType::Server)));
        $this->dispatch(new UpdateProcessCommand($waiting->id, UpdateProcessData::new(ProcessType::Monitor)));

        $eachMinute = [
            $stuck->id => 1,
            $busy->id => 50,
            $printing->id => 0,
            $server->id => 0,
            $waiting->id => 0,
        ];

        $this->superviseMinutes(1, 3, $eachMinute, $printing);
        $this->assertSame([], $this->stoppedAsIdle());

        $this->superviseMinutes(4, 8, $eachMinute, $printing);
        $this->assertSame([$stuck->id => 3], $this->stoppedAsIdle());

        $stopping = Process::query()->whereNotNull('stop_requested_at')->pluck('id')->all();

        $this->assertSame([$stuck->id], $stopping);
        $this->assertTrue(Process::query()->findOrFail($unknown->id)->asked_at->isDefined());
    }

    public function test_the_setting_lets_a_process_that_does_nothing_go_on(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessSupervisor::STOP_IDLE_AFTER_MINUTES, 0));

        $idle = $this->runningProcess();
        $printing = $this->runningProcess();

        $this->superviseMinutes(1, 8, [$idle->id => 0], $printing);

        $this->assertSame([], $this->stoppedAsIdle());
    }

    public function test_the_agent_is_asked_after_every_five_minutes_a_process_runs(): void
    {
        $this->workingAgent();

        $process = $this->runningProcess();

        $this->travel(4)->minutes();
        $this->assertSame([], $this->requestedInRound());

        $this->travel(80)->seconds();
        $this->assertSame([$process->id], $this->requestedInRound());
        $this->assertSame([], $this->requestedInRound());

        $this->travel(4)->minutes();
        $this->assertSame([], $this->requestedInRound());

        // Ten minutes after its start, not five after the last question, which came some seconds late.
        $this->travel(40)->seconds();
        $this->assertSame([$process->id], $this->requestedInRound());
    }

    public function test_the_agent_is_asked_about_a_process_that_prints_or_computes_once_it_runs_long_and_every_hour(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 3));

        $computing = $this->runningProcess();
        $printing = $this->runningProcess();
        $waiting = $this->runningProcess();

        $this->dispatch(new UpdateProcessCommand($waiting->id, UpdateProcessData::new(ProcessType::Monitor)));
        $this->superviseMinutes(1, 14, [$computing->id => 10, $waiting->id => 0], $printing);

        $this->assertSame([$waiting->id], array_keys($this->requestTimes()));

        $this->superviseMinutes(15, 15, [$computing->id => 10, $waiting->id => 0], $printing);

        $timesOnceLong = $this->requestTimes();

        $this->assertSame([$computing->id, $printing->id, $waiting->id], array_keys($timesOnceLong));

        $this->superviseMinutes(16, 59, [$computing->id => 10, $waiting->id => 0], $printing);

        $this->assertSame($timesOnceLong[$computing->id], $this->requestTimes()[$computing->id]);
        $this->assertSame($timesOnceLong[$printing->id], $this->requestTimes()[$printing->id]);

        $this->superviseMinutes(60, 60, [$computing->id => 10], $printing);

        $this->assertNotSame($timesOnceLong[$computing->id], $this->requestTimes()[$computing->id]);
        $this->assertNotSame($timesOnceLong[$printing->id], $this->requestTimes()[$printing->id]);
    }

    public function test_a_command_the_driver_moved_to_the_background_is_asked_about_as_well(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->travel(5)->minutes();
        $this->assertSame([$moved->id], $this->requestedInRound());
    }

    public function test_a_command_of_a_native_agent_is_followed_once_it_runs_for_five_minutes(): void
    {
        $runId = $this->containerRun();
        $requestId = $this->requestShellOfNative($runId);
        [$segment] = $this->recordSegmentsOf(DriverRun::query()->sole()->actor_id, $requestId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(4)->minutes();
        $this->superviseAll();
        $this->assertSame(0, Process::query()->count());

        $this->travel(1)->minutes();
        $this->recordEvents();
        $this->superviseAll();
        $this->superviseAll();

        $process = Process::query()->sole();

        $this->assertSame(5, $process->minutesRunning());
        $this->assertRaised(
            ProcessReviewRequested::class,
            static fn (ProcessReviewRequested $requested): bool => $requested->isOfNative,
        );
    }

    public function test_a_command_of_a_native_agent_with_a_run_of_its_own_is_followed_as_its_own(): void
    {
        $childId = $this->newActor()->actorId();
        $open = new OpenObservedRunCommand($childId, $this->containerRun(), 'chat', 'a63b');
        $requestId = $this->requestShellOfNative($this->dispatch($open)->id);
        [$segment] = $this->recordSegmentsOf($childId, $requestId, 1);

        $this->signal($segment, ShellSegmentSignal::Started);
        $this->travel(5)->minutes();
        $this->superviseAll();

        $this->assertSame($childId, Process::query()->sole()->actor_id);
    }

    public function test_a_command_of_a_native_agent_that_ended_or_is_not_known_to_run_is_not_followed(): void
    {
        $runId = $this->containerRun();
        $actorId = DriverRun::query()->sole()->actor_id;

        $this->requestShellOfNative($runId, 'time make');
        [$stopped] = $this->recordSegmentsOf($actorId, $this->requestShellOfNative($runId), 1);

        $this->signal($stopped, ShellSegmentSignal::Started);
        $this->signal($stopped, ShellSegmentSignal::Stopped);
        $this->travel(5)->minutes();
        $this->superviseAll();

        $this->assertSame(0, Process::query()->count());
    }

    public function test_the_time_a_process_waits_in_line_does_not_count(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $first = $this->runningProcess();
        $second = $this->startProcess();

        $this->travel(30)->minutes();
        $this->assertSame([$first->id], $this->requestedInRound());

        $this->dispatch(new FinishProcessCommand($first->id, FinishProcessData::new(0)));
        $this->recordStart($second->id);
        $this->travel(4)->minutes();
        $this->assertSame([], $this->requestedInRound());

        $this->travel(1)->minutes();
        $this->assertSame([$second->id], $this->requestedInRound());
    }

    public function test_nothing_is_asked_about_a_process_that_ended_or_one_that_is_a_server(): void
    {
        $this->workingAgent();

        $ended = $this->runningProcess();
        $server = $this->runningProcess();

        $this->travel(5)->minutes();
        $this->assertSame([$ended->id, $server->id], $this->requestedInRound());

        $this->dispatch(new FinishProcessCommand($ended->id, FinishProcessData::new(0)));
        $this->dispatch(new UpdateProcessCommand($server->id, UpdateProcessData::new(ProcessType::Server)));
        $this->travel(5)->hours();
        $this->assertSame([], $this->requestedInRound());
    }

    public function test_the_setting_changes_the_time(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessSupervisor::REVIEW_EVERY_MINUTES, 12));

        $process = $this->runningProcess();

        $this->travel(11)->minutes();
        $this->assertSame([], $this->requestedInRound());

        $this->travel(1)->minutes();
        $this->assertSame([$process->id], $this->requestedInRound());
    }

    #[WritesRecords('native work and an end after which nothing else starts, so only the count of the round changes')]
    public function test_a_round_asks_the_database_as_often_for_four_processes_as_for_one(): void
    {
        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 4));

        $running = array_map(fn (): string => $this->runningProcess()->id, range(1, 4));

        $this->startProcess();

        $ofNativeChild = $this->startProcess();

        Process::query()->whereKey($ofNativeChild->id)->update(['native_key' => 'a63b']);

        $this->superviseAll();

        $queriesForFour = $this->queriesOfRound();

        Process::query()->whereKey(array_slice($running, 1))->update(['status' => ProcessStatus::Finished]);

        $this->assertSame($this->queriesOfRound(), $queriesForFour);
    }

    public function test_a_process_that_cannot_be_looked_at_leaves_the_others_watched(): void
    {
        Exceptions::fake();

        $runId = $this->containerRun();
        [$broken, $brokenSegment] = $this->movedCommandWithSegments($runId, 1);
        $sound = $this->moveCommandToBackground($runId, driverCallId: 'second-call');
        [$soundSegment] = $this->recordSegmentsOf($sound->actor_id, $sound->tool_call_id, 1);

        $this->signal($brokenSegment, ShellSegmentSignal::Started);
        $this->signal($soundSegment, ShellSegmentSignal::Started);
        Process::saving(static function (Process $process) use ($broken): void {
            if ($process->is($broken)) {
                throw new RuntimeException();
            }
        });

        $this->travel(6)->minutes();
        $this->superviseAll();

        Exceptions::assertReportedCount(1);
        $this->assertTrue($sound->refresh()->asked_at->isDefined());
    }

    /**
     * Runs the round of every minute.
     */
    private function superviseAll(): void
    {
        $this->app->make(ProcessSupervisor::class)();
    }

    /**
     * Runs the round of every minute, and gives how often it asked the database something.
     */
    private function queriesOfRound(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->superviseAll();

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /**
     * Runs the round of each of these minutes, in which the program beside each process keeps its processor time.
     *
     * @param  int  $first
     * @param  int  $last
     * @param  array<string, int>  $eachMinute  the hundredths of a second a process uses in a minute, by its id
     * @param  ProcessResource  $printing  the process that prints a line every minute
     */
    private function superviseMinutes(int $first, int $last, array $eachMinute, ProcessResource $printing): void
    {
        $root = config()->string('journal.accounts.driver_stdio_root');
        $folder = new AgentContainer($printing->actorId)->processesFolderIn($root);

        File::ensureDirectoryExists($folder);

        foreach (range($first, $last) as $minute) {
            $this->travel(1)->minutes();

            foreach ($eachMinute as $processId => $used) {
                File::put("{$folder}/{$processId}.used", $used * $minute."\n");
                touch("{$folder}/{$processId}.used", now()->getTimestamp());
            }

            File::put("{$folder}/{$printing->id}.log", "line {$minute}\n");
            touch("{$folder}/{$printing->id}.log", now()->getTimestamp());

            $this->superviseAll();
        }
    }

    /**
     * For how many minutes each process that was stopped for it did nothing, by the id of the process.
     *
     * @return array<string, int>
     */
    private function stoppedAsIdle(): array
    {
        return Process::query()->whereNotNull('idle_minutes')->get()
            ->mapWithKeys(static fn (Process $process): array => [$process->id => $process->idle_minutes->get()])
            ->all();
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
     * A process an agent started at a terminal, which its waiter took.
     */
    private function processAtTerminal(): ProcessResource
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        ));

        $this->domain(CurrentRun::class)->enter($run);

        $process = $this->startProcess();

        $this->domain(TerminalProcessQueue::class)->take($run->id, [], []);

        return $process;
    }

    /**
     * Starts the run of a terminal chat, and gives its id.
     */
    private function terminalRun(): string
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        ))->id;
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

        return [$moved, ...$this->recordSegmentsOf($moved->actor_id, $moved->tool_call_id, $count)];
    }

    /**
     * Records this many segments for the actor's shell call, none of them started, and gives their ids.
     *
     * @param  string  $actorId
     * @param  string  $callId
     * @param  int  $count
     * @return list<string>
     */
    private function recordSegmentsOf(string $actorId, string $callId, int $count): array
    {
        $ids = array_map(static fn (): string => (string) Str::ulid(), range(1, $count));
        $segments = array_map(
            static fn (string $id): WrappedSegmentData => WrappedSegmentData::from(['id' => $id, 'text' => 'npm test']),
            $ids,
        );

        $this->dispatch(new RecordShellSegmentsCommand($actorId, $callId, $segments));

        return $ids;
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

    /**
     * Records the agent stopping the background work its driver gave the id.
     */
    private function stopTask(string $runId, string $taskId): void
    {
        $call = new HookProtocol()->callOf([
            'hook_event_name' => 'PostToolUse',
            'tool_use_id' => (string) Str::ulid(),
            'tool_name' => 'TaskStop',
            'tool_input' => ['task_id' => $taskId],
        ]);

        $this->dispatch(new RecordHookCallCommand(
            $runId,
            $call->withHookId((string) Str::ulid()),
            HookResponse::neutral(),
        ));
    }

    /**
     * Starts a process whose program reported its start.
     */
    private function runningProcess(): ProcessResource
    {
        $process = $this->startProcess();

        $this->recordStart($process->id);

        return $process;
    }

    /**
     * Records that the program of the process started now.
     */
    private function recordStart(string $processId): void
    {
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp(), 0);

        $this->dispatch(new RecordShellSegmentSignalCommand($processId, $start));

        $this->assertTrue(Process::query()->findOrFail($processId)->started_at->isDefined());
    }

    /**
     * Runs the round of every minute, and gives the processes it asked about.
     *
     * @phpstan-impure
     *
     * @return list<string>
     */
    private function requestedInRound(): array
    {
        $before = $this->requestTimes();

        $this->app->make(ProcessSupervisor::class)();

        return array_keys(array_diff_assoc($this->requestTimes(), $before));
    }

    /**
     * When the agent was last asked about each process it was asked about, by the id of the process.
     *
     * @return array<string, string>
     */
    private function requestTimes(): array
    {
        return Process::query()->whereNotNull('asked_at')->oldest('id')->get()
            ->mapWithKeys(static fn (Process $process): array => [$process->id => $process->asked_at->get()])
            ->all();
    }
}
