<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Commands\RetryProcessRun\RetryProcessRunCommand;
use App\Deprecated\Processes\Commands\StopLeftoverProcesses\StopLeftoverProcessesCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Exceptions\RetryRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use Tests\Fixtures\Agents\TestStart;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A retry admits the same line as a new run, and the lost one stays lost.
 */
#[TestsCommand(RetryProcessRunCommand::class)]
final class RetryProcessRunTest extends TestCase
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

    public function test_a_retry_admits_the_same_line_as_a_new_run_and_the_lost_one_stays_lost(): void
    {
        $this->silence();
        $this->artisan('process:reconcile');
        $other = new RetryProcessRunCommand($this->run->id, 'cat README.md', 'key-2', projectSelectionKey: ProjectSelection::all()->key());
        $this->assertThrows(fn () => $this->journal->runAs('Test agent', $other), RetryRefused::class);
        $retry = new RetryProcessRunCommand($this->run->id, 'cat composer.json', 'key-2', projectSelectionKey: ProjectSelection::all()->key());
        $retried = $this->journal->runAs('Test agent', $retry)->get()->id;
        $this->journal->owner()->asOwner(new StopLeftoverProcessesCommand($this->run->id));

        $this->assertNotSame($this->run->id, $retried);
        $this->assertSame(LifecycleStatus::Lost, $this->run->refresh()->lifecycle);
        $this->assertTrue($this->run->isStale());
    }

    private function silence(): void
    {
        ProcessRun::query()
            ->withoutGlobalScopes()
            ->whereKey($this->run->id)
            ->update(['heartbeat_at' => now()->subMinutes(5)]);
    }
}
