<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\ReconcileLostRuns\ReconcileLostRunsCommand;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use Tests\Fixtures\Agents\TestStart;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A silent run is lost with no status and incomplete capture, and a run that still beats is left alone.
 */
#[TestsCommand(ReconcileLostRunsCommand::class)]
final class ReconcileLostRunsTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    private ProcessRun $run;

    private SegmentRun $segment;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->start = $this->journal->signedStart('Test agent');
        $this->start->startRequest($this->app);
        $command = new RecordProcessRunCommand(ShellDialect::Bash, 'cat composer.json', base_path(), 'key-1', projectSelectionKey: ProjectSelection::all()->key());
        $recorded = $this->journal->runAs('Test agent', $command)->get();
        $this->run = ProcessRun::query()->withoutGlobalScopes()->findOrFail($recorded->outcome->runId);
        $this->run->consumeFor('test-key', (string) config('app.key'));
        $this->segment = $this->run->createSegmentRun(new SegmentKey(1, 1, 'cat'));
        $this->segment->start('host', 1);
    }

    public function test_a_silent_run_is_lost_with_no_status_and_incomplete_capture(): void
    {
        $this->silence();

        $this->artisan('process:reconcile')->expectsOutputToContain('1 runs marked lost')->assertExitCode(0);

        $segment = $this->segment->refresh();
        $this->assertSame(LifecycleStatus::Lost, $segment->lifecycle);
        $this->assertSame(SegmentEndType::Unavailable, $segment->end_type);
        $this->assertFalse($segment->end->hasStatus());
        $this->assertSame(CaptureStatus::Incomplete, $segment->capture_state);
        $this->assertSame(LifecycleStatus::Lost, $this->run->refresh()->lifecycle);
        $this->assertSame(0, ResultReceipt::query()->count());
    }

    public function test_a_run_that_still_beats_is_left_alone(): void
    {
        $this->run->recordHeartbeat();

        $this->artisan('process:reconcile')->expectsOutputToContain('0 runs marked lost');

        $this->assertSame(LifecycleStatus::Running, $this->segment->refresh()->lifecycle);
    }

    public function test_a_run_that_beats_now_is_lost_once_its_silence_window_has_passed(): void
    {
        $this->run->recordHeartbeat();
        $this->travel(ProcessRun::REPLAY_WINDOW_SECONDS + 1)->seconds();

        $lost = $this->journal->asSystem(new ReconcileLostRunsCommand())->get();

        $this->assertSame([1, LifecycleStatus::Lost], [$lost, $this->run->refresh()->lifecycle]);
    }

    private function silence(): void
    {
        ProcessRun::query()
            ->withoutGlobalScopes()
            ->whereKey($this->run->id)
            ->update(['heartbeat_at' => now()->subMinutes(5)]);
    }
}
