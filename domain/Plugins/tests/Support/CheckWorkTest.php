<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Events\ProcessReviewRequested;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Jobs\TryProcessLineAgain;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\ProcessSupervisor;
use App\Engine\Shell\Resources\ProcessResource;
use App\Engine\Shell\UnreportedProcessFinisher;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\ScheduleAdvisoryCheck\ScheduleAdvisoryCheckCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Data\SkippedRuleData;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Jobs\RecoverPluginCheckRuns;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\CheckRunner;
use Domain\Plugins\Support\CheckWork;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

/**
 * Tests that a check of a plugin waits in the line of processes beside those of agents, and ends together with its
 * process.
 */
#[TestSubject(CheckWork::class)]
final class CheckWorkTest extends AgentContainerTestCase
{
    use RunsPluginChecks;
    use SeedsAccounts;

    private string $agentId;

    private string $pluginId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The queue of the tests has no later: it would try the line again in the middle of the command that filled it.
        Queue::fake([TryProcessLineAgain::class]);

        $this->agentId = $this->workingAgent();
        $this->pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->stopFolderSearch($this->pluginId);
        $this->scannerPrints(self::passed());

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));
    }

    public function test_a_check_starts_once_the_process_before_it_in_the_line_ended(): void
    {
        $running = $this->startAsAgent();
        $run = $this->startCheck();
        $process = $this->processOf($run);

        $this->assertSame([CheckRunState::Queued, ProcessStatus::Queued], [$run->state, $process->status]);
        $this->assertSame([ProcessType::Test, 1], [$process->type, $process->queuePosition()]);
        $this->assertTrue($process->number->isDefined());
        $this->assertSame('Queued · 1st', $this->shownLabelOf($run));

        $this->recordEnd($running, 0);

        $process->refresh();

        $this->assertSame(CheckRunState::Passed, $this->storedCheck($run->id)->state);
        $this->assertSame(__('plugins.states.passed'), $this->shownLabelOf($run));
        $this->assertSame([ProcessStatus::Finished, 0], [$process->status, $process->exit_code->get()]);
        $this->assertTrue($process->started_at->isDefined());
        $this->assertStringContainsString(__('plugins.states.passed'), $process->output->get());
    }

    public function test_the_page_of_a_scan_that_waits_for_the_processor_says_so(): void
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 3));
        $this->dispatch(new RecordHealthCommand([new HealthReading(HealthMeasure::Processor, 99, 90)]));
        $this->startAsAgent();

        $run = $this->startCheck();

        $this->assertSame(__('core.engine.shell.line_wait.processor'), $this->shownLabelOf($run));
    }

    public function test_a_check_that_ended_frees_its_turn_for_a_process_of_an_agent(): void
    {
        $this->startCheck();

        $started = $this->startAsAgent();

        $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($started->id)->status);
    }

    public function test_stop_ends_the_check_in_the_line_and_the_one_that_runs(): void
    {
        Bus::fake([RunPluginCheck::class]);

        $running = $this->startCheck();
        $queued = $this->startCheck();
        $states = [$this->processOf($running)->status, $this->processOf($queued)->status];

        $this->assertSame([ProcessStatus::Running, ProcessStatus::Queued], $states);

        foreach ([$queued, $running] as $run) {
            $this->dispatch(new StopProcessCommand($this->processOf($run)->id));

            $this->assertSame(CheckRunState::Cancelled, $this->storedCheck($run->id)->state);
            $this->assertSame(ProcessStatus::Stopped, $this->processOf($run)->status);
        }
    }

    public function test_a_cancelled_check_stops_its_process_and_gives_its_turn_to_the_next(): void
    {
        Bus::fake([RunPluginCheck::class]);

        $first = $this->startCheck();
        $second = $this->startCheck();

        $this->assertTrue($this->dispatch(new CancelPluginCheckCommand($this->pluginId, $first->id)));

        $this->assertSame(ProcessStatus::Stopped, $this->processOf($first)->status);
        $this->assertSame(ProcessStatus::Running, $this->processOf($second)->status);
    }

    public function test_a_check_that_ran_out_of_time_says_so_and_names_what_it_found(): void
    {
        $findings = self::reportWithFinding(CheckRunState::Findings)->findings;
        $coverage = CheckCoverageData::from(['skipped' => [SkippedRuleData::ofFile('b.php', 'checker-timeout')]]);

        $this->scannerPrints(new CheckReport(CheckRunState::Incomplete, $findings, $coverage));

        $process = $this->processOf($this->startCheck());

        $this->assertSame([ProcessStatus::Finished, 1], [$process->status, $process->exit_code->get()]);
        $this->assertStringContainsString(__('plugins.reasons.checker-timeout'), $process->output->get());
        $this->assertStringContainsString('a.php:3 line-width', $process->output->get());
    }

    public function test_only_a_user_and_the_agent_whose_edits_set_it_off_stop_a_check(): void
    {
        Bus::fake([RunPluginCheck::class]);

        $editor = $this->agentActor();
        $run = $this->scheduleAs($editor);
        $process = $this->processOf($run);

        $this->assertSame($editor->actorId(), $process->actor_id);

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch(
                new StopProcessCommand($process->id),
            )),
            ProcessRefused::class,
        );

        $this->assertSame(ProcessStatus::Running, $process->refresh()->status);

        $this->asActor($editor, fn () => $this->dispatch(new StopProcessCommand($process->id)));

        $this->assertSame(CheckRunState::Cancelled, $this->storedCheck($run->id)->state);
    }

    public function test_a_check_keeps_its_agent_neither_busy_nor_asked_for_a_look(): void
    {
        Bus::fake([RunPluginCheck::class]);

        $editor = $this->agentActor();
        $process = $this->processOf($this->scheduleAs($editor));

        $this->travel(90)->minutes();

        $this->recordEvents();

        $this->app->make(ProcessSupervisor::class)();

        $this->assertNotRaised(ProcessReviewRequested::class);
        $this->assertSame(ProcessStatus::Running, $process->refresh()->status);
        $this->assertSame([], $this->app->make(ProcessReader::class)->runningInBackgroundOf($editor->actorId()));
    }

    public function test_a_start_that_got_lost_is_sent_again_and_one_that_waits_for_its_turn_is_not(): void
    {
        Bus::fake([RunPluginCheck::class]);

        $run = $this->startCheck();

        $this->startCheck();
        $this->travel(2)->minutes();
        $this->recoverRuns();

        Bus::assertDispatchedTimes(RunPluginCheck::class, 1);

        // One that still waits in the queue is not sent beside itself.
        foreach (range(1, 3) as $_) {
            $this->travel(2)->minutes();

            $this->recoverRuns();
        }

        Bus::assertDispatchedTimes(RunPluginCheck::class, 2);

        $this->travel(CheckRunner::CLAIM_SECONDS)->seconds();

        $this->recoverRuns();

        Bus::assertDispatchedTimes(RunPluginCheck::class, 3);
        Bus::assertDispatched(RunPluginCheck::class, static fn (RunPluginCheck $job): bool => $job->runId === $run->id);
    }

    #[WritesRecords('a run whose worker was lost before it joined the line')]
    public function test_a_run_without_a_process_joins_the_line_in_the_next_round(): void
    {
        Bus::fake([RunPluginCheck::class]);

        $run = $this->startCheck();

        Process::query()->delete();

        $this->travel(2)->minutes();
        $this->recoverRuns();

        $this->assertSame(ProcessStatus::Running, $this->processOf($run)->status);
    }

    #[WritesRecords('a run that went while it worked, as the oldest do')]
    public function test_the_process_of_a_run_that_is_no_longer_kept_ends(): void
    {
        Bus::fake([RunPluginCheck::class]);

        $process = $this->processOf($this->startCheck());

        Plugin::query()->findOrFail($this->pluginId)->checkRuns()->delete();

        $this->travel(2)->minutes();

        $this->app->make(UnreportedProcessFinisher::class)();

        $this->assertSame(ProcessStatus::Finished, $process->refresh()->status);
    }

    /**
     * Starts a process of the working agent.
     */
    private function startAsAgent(): ProcessResource
    {
        return $this->asActor($this->agentId, fn (): ProcessResource => $this->startProcess());
    }

    /**
     * Starts a check of the project by its owner, and gives it as it stands then.
     */
    private function startCheck(): PluginCheckRun
    {
        $started = $this->dispatch(new StartPluginCheckCommand($this->pluginId, self::PROJECT));

        return $this->storedCheck($started->id);
    }

    /**
     * Schedules a check for the edits of the agent.
     */
    private function scheduleAs(Actor $agent): PluginCheckRun
    {
        $choice = Plugin::query()->findOrFail($this->pluginId)->projectPlugins()->firstOrFail();

        $data = ScheduleAdvisoryCheckData::new(
            strtolower((string) Str::ulid()),
            self::PROJECT,
            'line-counter',
            $choice->grant_revision,
            CheckoutScope::Own,
            new Some(self::CHECKOUT),
        );

        $this->asActor($agent, fn () => $this->dispatch(new ScheduleAdvisoryCheckCommand($this->pluginId, $data)));

        return $this->storedCheck($data->runId);
    }

    /**
     * The run as it is stored.
     */
    private function storedCheck(string $runId): PluginCheckRun
    {
        return Plugin::query()->findOrFail($this->pluginId)->checkRuns()->findOrFail($runId);
    }

    /**
     * How the page of the run says it stands.
     */
    private function shownLabelOf(PluginCheckRun $run): string
    {
        return $this->get(route('plugins.checks.show', [$run->plugin_id, $run->id]))->inertiaProps('run.outcome.label');
    }

    /**
     * The process of the run.
     */
    private function processOf(PluginCheckRun $run): Process
    {
        return Process::query()->forWork(CheckLine::workOf($run))->sole();
    }

    /**
     * Runs the round that looks after the runs that wait.
     */
    private function recoverRuns(): void
    {
        $this->app->call([new RecoverPluginCheckRuns(), 'handle']);
    }
}
