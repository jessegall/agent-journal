<?php

declare(strict_types=1);

namespace Tests\States;

use App\Events\Agents\SubagentJobSettled;
use App\States\StartPayloads\SubagentWaitStart;
use App\States\StateBuilder;
use App\States\SubagentWaitState;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A parent's wait holds it while any job it waits on runs, ignores other jobs, and finishes once the last one ended.
 */
#[TestsState(SubagentWaitState::class)]
final class SubagentWaitStateTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    public function test_the_wait_finishes_once_its_last_job_ended(): void
    {
        $this->journal->owner()->agent('Parent');
        $wait = $this->app->make(StateBuilder::class)->makeAs(
            SubagentWaitState::class,
            new SubagentWaitStart($this->journal->agentCalled('Parent')->id, ['job-1', 'job-2']),
        );

        $this->journal->pushState('Parent', $wait)->stateOn('Parent', $wait, fn (StateHandle $handle) => $handle
            ->event(new SubagentJobSettled('job-1', 'parent', 'child'), fn (StateAssert $state) => $state->isLive())
            ->event(new SubagentJobSettled('job-9', 'parent', 'child'), fn (StateAssert $state) => $state->isLive())
            ->event(
                new SubagentJobSettled('job-2', 'parent', 'child'),
                fn (StateAssert $state) => $state->isFinished(),
            ));
    }
}
