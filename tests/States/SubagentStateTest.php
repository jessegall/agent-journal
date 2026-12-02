<?php

declare(strict_types=1);

namespace Tests\States;

use App\Agents\Events\SubagentJobSettled;
use App\Agents\Events\SubagentOriginDelivered;
use App\States\AgentState;
use App\States\StartPayloads\SubagentStart;
use App\States\StateBuilder;
use App\States\SubagentState;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A parent waits on its job without being asked anything, is told once the job ends, and finishes once that outcome
 * reached it; the brief's delivery before the end is not the outcome.
 */
#[TestsState(SubagentState::class)]
final class SubagentStateTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string JOB = 'job-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Parent');
    }

    public function test_the_parent_is_told_once_the_job_ends_and_finishes_when_the_outcome_reached_it(): void
    {
        $this->journal
            ->pushState('Parent', $this->jobState())
            ->stateOn('Parent', $this->jobState(), fn (StateHandle $job) => $job
                ->event(
                    new SubagentOriginDelivered('brief', self::JOB),
                    fn (StateAssert $state) => $state->where('wasDelivered', false)->where('hasEnded', false),
                )
                ->event(
                    new SubagentJobSettled(self::JOB, 'parent', 'child'),
                    fn (StateAssert $state) => $state->where('hasEnded', true)->where('wasDelivered', false),
                )
                ->event(
                    new SubagentOriginDelivered('outcome', self::JOB),
                    fn (StateAssert $state) => $state->isFinished(),
                ));
    }

    private function jobState(): AgentState
    {
        return $this->app->make(StateBuilder::class)->make(
            new SubagentStart(self::JOB, $this->journal->agentCalled('Parent')->id),
        );
    }
}
