<?php

declare(strict_types=1);

namespace Tests\States;

use App\Agents\Events\SubagentJobSettled;
use App\States\AgentState;
use App\States\ReportToParentState;
use App\States\StartPayloads\ReportToParentStart;
use App\States\StateBuilder;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A child owes its report until its own job ends; another job's end changes nothing.
 */
#[TestsState(ReportToParentState::class)]
final class ReportToParentStateTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string JOB = 'job-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Child');
    }

    public function test_the_report_is_owed_until_the_childs_own_job_ends(): void
    {
        $this->journal
            ->pushState('Child', $this->reportState())
            ->stateOn('Child', $this->reportState(), fn (StateHandle $report) => $report
                ->event(
                    new SubagentJobSettled('job-2', 'parent', 'child'),
                    fn (StateAssert $state) => $state->where('hasEnded', false),
                )
                ->event(
                    new SubagentJobSettled(self::JOB, 'parent', 'child'),
                    fn (StateAssert $state) => $state->isFinished(),
                ));
    }

    private function reportState(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new ReportToParentStart(self::JOB, $this->journal->agentCalled('Child')->id),
        );
    }
}
