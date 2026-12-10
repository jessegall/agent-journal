<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Processes;

use App\Deprecated\Processes\Commands\StartProcess\StartProcessCommand;
use App\Deprecated\Processes\Commands\StopProcessRun\StopProcessRunCommand;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Events\ProcessRunConsumed;
use App\Deprecated\Processes\Watched\WatchedProcessService;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A watched run stopped before its supervisor claims it is left alone, and one asked to stop at its claim never starts
 * its command: both end stopped without the supervisor reaching Docker.
 */
#[TestsMachinery(WatchedProcessService::class)]
final class WatchedProcessServiceTest extends TestCase
{
    use RefreshHookDatabase;

    private int $number;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn('container-1');
        $this->number = $this->journal->runAs(
            'Builder',
            new StartProcessCommand(line: 'sleep 300', name: 'wait five minutes', group: ShellCommandGroup::Tool, projectSelectionKey: ProjectSelection::all()->key()),
        )->get()->output;
    }

    public function test_a_run_stopped_before_its_claim_is_left_alone(): void
    {
        $runId = $this->journal->runOfOutput($this->number)->id;
        $this->journal->runAs('Builder', new StopProcessRunCommand($runId, 'owner-stop'));

        $run = $this->journal->superviseOutput($this->number)->runOfOutput($this->number);

        $this->assertSame([LifecycleStatus::Stopped, null], [$run->lifecycle, $run->exec_id]);
    }

    public function test_a_run_requested_to_stop_at_its_claim_never_starts_its_command(): void
    {
        $this->journal->stopOutputAt($this->number, ProcessRunConsumed::class, 'owner-stop');

        $run = $this->journal->superviseOutput($this->number)->runOfOutput($this->number);

        $this->assertSame([LifecycleStatus::Stopped, null], [$run->lifecycle, $run->exec_id]);
        $this->assertSame(LifecycleStatus::Stopped, $run->segments()->sole()->lifecycle);
    }

    public function test_a_supervisor_with_no_project_selected_claims_its_run_of_a_project(): void
    {
        $runId = $this->journal->runOfOutput($this->number)->id;
        $this->journal->stopOutputAt($this->number, ProcessRunConsumed::class, 'owner-stop');
        $this->app->make(CurrentProject::class)->select(ProjectSelection::none());

        $this->app->make(WatchedProcessService::class)->supervise($runId);

        $actual = ProcessRunResolver::one($runId)->acrossActors()->acrossProjects()->resolve()->lifecycle;
        $this->assertSame(
            LifecycleStatus::Stopped,
            $actual,
        );
    }
}
