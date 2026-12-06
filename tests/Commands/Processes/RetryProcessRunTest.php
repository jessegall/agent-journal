<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Access\Contracts\ShellAdmission;
use App\Access\Dtos\OwnerAuthority;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Bus\Contracts\CommandBus;
use App\Processes\Commands\RetryProcessRun\RetryProcessRunCommand;
use App\Processes\Commands\StopLeftoverProcesses\StopLeftoverProcessesCommand;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\ShellDialect;
use App\Processes\Exceptions\RetryRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestActorFactory;
use Tests\TestCase;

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
        $context = ExecutionContext::inFolder(base_path());
        $admissions = $this->app->make(ShellAdmission::class);
        $admission = $admissions->admit('cat composer.json', ShellDialect::Bash, $context, 'key-1');
        $this->run = ProcessRun::query()->withoutGlobalScopes()->findOrFail($admission->runId());
        $this->run->consumeFor('test-key', (string) config('app.key'));
        $this->segment = SegmentRun::create($this->run, new SegmentKey(1, 1, 'cat'));
        $this->segment->start('host', 1);
    }

    public function test_a_retry_admits_the_same_line_as_a_new_run_and_the_lost_one_stays_lost(): void
    {
        $this->silence();
        $this->artisan('process:reconcile');
        $this->setActor(TestActorFactory::user(7));
        $bus = $this->app->make(CommandBus::class);

        $other = new RetryProcessRunCommand($this->run->id, 'cat README.md', 'key-2');
        $this->assertThrows(fn () => $bus->run($other), RetryRefused::class);
        $retried = $bus->run(new RetryProcessRunCommand($this->run->id, 'cat composer.json', 'key-2'))->get();
        $bus->run(new StopLeftoverProcessesCommand($this->run->id));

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

    private function setActor(ActorReference $actor): void
    {
        $this->app->forgetScopedInstances();
        $this->app->make(CurrentActorSetter::class)->set($actor, new OwnerAuthority('test'));
    }
}
